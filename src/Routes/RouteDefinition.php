<?php

namespace Mapit\Routes;

/** One route as a reader found it. Pure data; `id()` follows graph schema section 6. */
final readonly class RouteDefinition
{
    /** @var list<string> */
    public array $methods;

    public string $uri;

    /**
     * @param  list<string>  $methods
     * @param  list<MiddlewareUse>  $middleware  in order, unique by id
     */
    public function __construct(
        array $methods,
        string $uri,
        public ?string $domain,
        public ?string $name,
        public RouteAction $action,
        public array $middleware,
        public ?string $file,
        public ?int $line,
        public string $snippet,
        /** Registered by a package or the framework, not by the app (runtime mode only). */
        public bool $vendor = false,
        /** Composer package name resolved from the action's path under `vendor/`. */
        public ?string $package = null,
        /** How the domain was written: `literal`, `env:<KEY>`, `config:<key>` or `expression`. Null when unknown. */
        public ?string $domainSource = null,
        /** Same values, set only when a group prefix was not a literal. */
        public ?string $prefixSource = null,
        /** A group prefix could not be read, so `uri` holds a `{?}` segment where it would be (ADR 0034). */
        public bool $uriUnreadable = false,
    ) {
        $this->methods = self::normalizeMethods($methods);
        $this->uri = self::normalizeUri($uri);
    }

    public function id(): string
    {
        return 'route:'.implode('|', $this->methods).':'.($this->domain ?? '').$this->uri;
    }

    /** Placeholder segment for a prefix that could not be read. Never a real URI segment. */
    public const UNREADABLE_SEGMENT = '{?}';

    /** @return list<string> the parameter names of a wildcard domain (`{tenant}.example.test` gives `tenant`) */
    public function domainParams(): array
    {
        if ($this->domain === null || $this->domainSource !== 'literal') {
            return [];
        }
        preg_match_all('/\{(\w+)\??\}/', $this->domain, $m);

        return array_values(array_unique($m[1]));
    }

    /** @param  list<string>  $methods @return list<string> upper-case, sorted, HEAD dropped when GET is present */
    public static function normalizeMethods(array $methods): array
    {
        $methods = array_values(array_unique(array_map('strtoupper', $methods)));
        if (in_array('GET', $methods, true)) {
            $methods = array_values(array_diff($methods, ['HEAD']));
        }
        sort($methods, SORT_STRING);

        return $methods;
    }

    /** Leading `/`, no trailing slash (except `/`). */
    public static function normalizeUri(string $uri): string
    {
        $trimmed = trim($uri, '/');

        return $trimmed === '' ? '/' : '/'.$trimmed;
    }

    public function with(?string $file, ?int $line, ?string $snippet = null, ?RouteAction $action = null, ?array $middleware = null): self
    {
        return new self(
            $this->methods, $this->uri, $this->domain, $this->name,
            $action ?? $this->action, $middleware ?? $this->middleware,
            $file, $line, $snippet ?? $this->snippet,
            $this->vendor, $this->package,
            $this->domainSource, $this->prefixSource, $this->uriUnreadable,
        );
    }
}
