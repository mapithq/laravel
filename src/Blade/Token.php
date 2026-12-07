<?php

namespace AbdullahDheir\Mapit\Blade;

/** An opening tag, a closing tag or a `@directive`, with where it starts and ends. */
final readonly class Token
{
    public const OPEN = 'open';

    public const CLOSE = 'close';

    public const DIRECTIVE = 'directive';

    /** @param  array<string, string>  $attributes  a bare attribute has the value '' */
    public function __construct(
        public string $type,
        public string $name,
        public int $offset,
        public int $end,
        public array $attributes = [],
        public ?string $arguments = null,
        public bool $selfClosing = false,
    ) {}
}
