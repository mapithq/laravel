<?php

namespace AbdullahDheir\Mapit\Inertia\Scan;

/** A visit a script makes: `router.post('/orders', data, { only: [...] })` and its spellings. */
final readonly class ScriptCall
{
    public const LITERAL = 'literal';

    public const PATTERN = 'pattern';

    public const DYNAMIC = 'dynamic';

    /**
     * @param  string  $urlKind  `literal`, `pattern` (`/orders/{}`: a literal with holes) or `dynamic` (an expression)
     * @param  string  $url  the URL, the pattern, or the source of the expression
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
    ) {}
}
