<?php

namespace AbdullahDheir\Mapit\Routes;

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
    ) {
        $this->methods = self::normalizeMethods($methods);
        $this->uri = self::normalizeUri($uri);
    }

    public function id(): string
    {
        return 'route:'.implode('|', $this->methods).':'.($this->domain ?? '').$this->uri;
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
        );
    }
}
