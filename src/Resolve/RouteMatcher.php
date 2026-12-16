<?php

namespace Mapit\Resolve;

use Mapit\Graph\Node;
use Mapit\Graph\NodeType;

/**
 * Which route a URL reaches, by method, URI and domain (ADR 0034). The resolver, Inertia links and
 * `Route::redirect()` share it, so the three agree.
 *
 * A route with no domain answers on any host. A route with a domain is a candidate only when the host
 * fits it: the same literal, or a `{param}.example.test` pattern. An `env()` or `config()` domain fits
 * no literal host. When the host is unknown, a route is chosen only if nothing else could answer. A
 * route under a prefix that could not be read is never matched by URI.
 */
final class RouteMatcher
{
    /** Routes one link may be linked to before it is left unresolved. */
    public const MAX_TARGETS = 3;

    /** @var array<string, array{uri: string, methods: list<string>, domain: string|null}> by route id */
    private array $routes = [];

    /** @var array<string, list<string>> `METHOD uri`, parameter names removed => route ids */
    private array $byShape = [];

    /** @param  iterable<Node>  $nodes  placeholders and nodes that are not routes are ignored */
    public function __construct(iterable $nodes)
    {
        foreach ($nodes as $node) {
            if ($node->type !== NodeType::Route || str_starts_with($node->id, 'route:?:')
                || ! isset($node->meta['uri']) || isset($node->meta['uri_unreadable'])) {
                continue;
            }
            $uri = (string) $node->meta['uri'];
            $methods = array_values($node->meta['methods'] ?? []);
            $this->routes[$node->id] = ['uri' => $uri, 'methods' => $methods, 'domain' => $node->meta['domain'] ?? null];
            foreach ($methods as $method) {
                $this->byShape["{$method} ".self::shape($uri)][] = $node->id;
            }
        }
    }

    /** @param  string|null  $domain  the host of the URL, or the domain of the page it is on; null when unknown */
    public function match(string $method, string $uri, ?string $domain = null): RouteMatch
    {
        $ids = $this->byShape["{$method} ".self::shape($uri)] ?? [];

        // `{id}` and `{user}` are one URL, but the route written the same way is the better reading of it,
        // unless that would drop a route of another domain.
        $exact = [];
        foreach ($ids as $id) {
            if ($this->routes[$id]['uri'] === $uri) {
                $exact[$this->routes[$id]['domain'] ?? ''] = true;
            }
        }
        $ids = array_values(array_filter($ids, fn (string $id): bool => $this->routes[$id]['uri'] === $uri
            || ! isset($exact[$this->routes[$id]['domain'] ?? ''])));

        return $this->choose($ids, $domain);
    }

    /**
     * Routes with the method whose URI the callback accepts, for a caller that matches URIs its own way.
     *
     * @param  callable(string): bool  $accepts
     * @return list<string>
     */
    public function matching(string $method, callable $accepts): array
    {
        return array_keys(array_filter($this->routes, static fn (array $route): bool => in_array($method, $route['methods'], true) && $accepts($route['uri'])));
    }

    /**
     * The domain rules, over routes that answer the URI.
     *
     * @param  list<string>  $ids
     */
    public function choose(array $ids, ?string $domain = null): RouteMatch
    {
        // `?` is an expression Mapit cannot name: it says nothing about the host.
        if ($domain === null || $domain === '?') {
            $bound = array_filter($ids, fn (string $id): bool => $this->routes[$id]['domain'] !== null);
            if ($bound === []) {
                return $this->plain($ids);
            }

            return count($ids) === 1 ? new RouteMatch([$ids[0] => 'any-domain'], true) : new RouteMatch;
        }

        // A host that is itself a pattern (the domain of a redirect's route) also stands for the hosts it
        // shares with other domains: on one of those, that route answers.
        $covered = str_contains($domain, '{') ? array_values(array_filter($ids, fn (string $id): bool => $this->routes[$id]['domain'] !== null
            && ! self::fits($this->routes[$id]['domain'], $domain) && self::overlaps($this->routes[$id]['domain'], $domain))) : [];
        $fitting = array_values(array_filter($ids, fn (string $id): bool => $this->routes[$id]['domain'] === null
            || self::fits($this->routes[$id]['domain'], $domain) || in_array($id, $covered, true)));
        $bound = array_filter($fitting, fn (string $id): bool => $this->routes[$id]['domain'] !== null);
        if ($bound === []) {
            return $this->plain($fitting);
        }
        // A route of the host and one with no domain, or two domain patterns: the one registered
        // first answers (Laravel 13 tries domain routes first), and Mapit does not track the order.
        if (count($fitting) > self::MAX_TARGETS) {
            return new RouteMatch(several: $fitting);
        }
        $targets = [];
        foreach ($fitting as $id) {
            $targets[$id] = $this->routes[$id]['domain'] === null ? null : 'domain-match';
        }

        return new RouteMatch($targets, count($targets) > 1 || $covered !== []);
    }

    /** @param  list<string>  $ids  routes with no domain */
    private function plain(array $ids): RouteMatch
    {
        return count($ids) === 1 ? new RouteMatch([$ids[0] => null]) : new RouteMatch(several: $ids);
    }

    /**
     * Whether a route on `$route` answers a request for `$host`, which may itself be the domain of another
     * route (`{tenant}.example.test`, `env(KEY)`): equal spellings are one domain.
     */
    public static function fits(string $route, string $host): bool
    {
        $pattern = strtolower(self::shape($route));
        $host = strtolower(self::shape($host));
        if ($pattern === $host) {
            return true;
        }
        if (str_contains($pattern, '(') || ! str_contains($pattern, '{}')) {
            return false;
        }

        return preg_match('/^'.str_replace('\{\}', '[^.{}()]+', preg_quote($pattern, '/')).'$/', $host) === 1;
    }

    /** Whether two domains can be one host: as many labels, and each pair able to be equal. */
    private static function overlaps(string $first, string $second): bool
    {
        $first = explode('.', self::shape($first));
        $second = explode('.', self::shape($second));
        if (count($first) !== count($second)) {
            return false;
        }
        foreach ($first as $i => $label) {
            if (! self::sameLabelPossible(strtolower($label), strtolower($second[$i]))) {
                return false;
            }
        }

        return true;
    }

    /** Two labels, parameters written `{}`: `shop-{}` can be `{}` or `shop-acme`, and never `blog-{}`. */
    private static function sameLabelPossible(string $first, string $second): bool
    {
        if (str_contains($first, '(') || str_contains($second, '(')) {
            return $first === $second;
        }
        if (! str_contains($first, '{}') || ! str_contains($second, '{}')) {
            return self::fits($first, $second) || self::fits($second, $first);
        }
        // Both have a parameter: only the text before the first and after the last can rule it out.
        $a = explode('{}', $first);
        $b = explode('{}', $second);

        return (str_starts_with($a[0], $b[0]) || str_starts_with($b[0], $a[0]))
            && (str_ends_with(end($a), end($b)) || str_ends_with(end($b), end($a)));
    }

    /**
     * Whether a URL on `$host` is one of the app's own. A pattern needs two literal labels
     * (`{tenant}.example.com`), or ends in `.localhost` or `.test`: `{account}.{tld}` or
     * `{sub}.{name}.com` would take other people's sites, so they claim none.
     *
     * @param  list<string>  $domains  see domainsOf()
     */
    public static function serves(array $domains, string $host): bool
    {
        foreach ($domains as $domain) {
            if (self::identifies($domain) && self::fits($domain, $host)) {
                return true;
            }
        }

        return false;
    }

    private static function identifies(string $domain): bool
    {
        $labels = explode('.', strtolower(self::shape($domain)));
        $literal = array_filter($labels, static fn (string $label): bool => ! str_contains($label, '{}'));
        if (count($literal) === count($labels)) {
            return true;
        }
        // `co.uk` and `com.au` are one suffix: anyone can register under them.
        if (count($labels) > 2 && strlen((string) end($labels)) === 2
            && in_array($labels[count($labels) - 2], ['ac', 'co', 'com', 'edu', 'gov', 'net', 'org'], true)) {
            array_pop($literal);
        }

        return count($literal) > 1 || in_array(end($labels), ['localhost', 'test'], true);
    }

    /**
     * The route domains a written URL could name: literals and patterns.
     *
     * @param  iterable<Node>  $nodes
     * @return list<string>
     */
    public static function domainsOf(iterable $nodes): array
    {
        $domains = [];
        foreach ($nodes as $node) {
            $domain = $node->type === NodeType::Route ? ($node->meta['domain'] ?? null) : null;
            if ($domain !== null && $domain !== '?' && ! str_contains($domain, '(')) {
                $domains[$domain] = true;
            }
        }

        return array_keys($domains);
    }

    /** A URI or domain with its parameter names taken out: `/{locale}/faq` and `/{lang}/faq` are one URL. */
    private static function shape(string $value): string
    {
        return preg_replace('/\{[^{}()]*\}/', '{}', $value);
    }
}
