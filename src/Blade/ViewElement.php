<?php

namespace Mapit\Blade;

/** An element found in a view, before it gets its id. */
final readonly class ViewElement
{
    /**
     * @param  non-empty-list<int>  $lines  evidence lines; the first one is where the element is
     * @param  list<array<string, mixed>>  $guards  enclosing `@can` / `@auth` / `@role` blocks
     * @param  array<string, mixed>  $meta
     * @param  string|null  $hint  what names a script element in its id: a `#id`, else null
     * @param  bool  $joined  a button that joined a form with `form=`: numbered after the others, so their ids stay
     */
    public function __construct(
        public int $offset,
        public array $lines,
        public string $kind,
        public string $method,
        public ?Target $target,
        public ?Label $label,
        public array $guards,
        public array $meta = [],
        public ?string $hint = null,
        public bool $joined = false,
    ) {}
}
