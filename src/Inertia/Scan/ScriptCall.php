<?php

namespace AbdullahDheir\Mapit\Inertia\Scan;

/** A visit a script makes: `router.post('/orders', data, { only: [...] })` and its spellings. */
final readonly class ScriptCall
{
    public const LITERAL = 'literal';

    public const PATTERN = 'pattern';

    public const DYNAMIC = 'dynamic';

    /** A named route: Ziggy's `route('orders.show')`, or a Wayfinder named route function. */
    public const ROUTE = 'route';

    /** A controller action by Wayfinder: `store.url()`, `OrderController.show(1)`. */
    public const ACTION = 'action';

    /**
     * @param  string  $urlKind  `literal`, `pattern` (`/orders/{}`: a literal with holes), `route` (a route name), `action` (`Class@method`) or `dynamic` (an expression)
     * @param  string  $url  the URL, the pattern, the route name, the action, or the source of the expression
     * @param  bool  $explicit  whether the call says its method (`router.post`, `{ method: 'post' }`); `router.visit(store())` does not
     * @param  list<string>  $only  the `only: [...]` partial reload keys
     * @param  string|null  $owner  the function the call is in, when it is in one that has a name
     */
    public function __construct(
        public string $method,
        public string $urlKind,
        public string $url,
        public array $only,
        public int $line,
        public ?string $owner = null,
        public bool $explicit = true,
    ) {}
}
