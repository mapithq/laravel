<?php

namespace Mapit\Blade;

/** Where a link or form points, as far as the source says. */
final readonly class Target
{
    public const NAME = 'name';

    public const URI = 'uri';

    public const ACTION = 'action';

    public const DYNAMIC = 'dynamic';

    /** @param  list<self>  $choices  for a dynamic target: the targets its ternary branches name */
    public function __construct(
        public string $kind,
        public ?string $value = null,
        public ?string $params = null,
        public array $choices = [],
        /** `helper:<function>` when an app function built the name (ADR 0037). */
        public ?string $via = null,
        /** The name is read through app code, so the edge is a reading, not a statement. */
        public bool $inferred = false,
    ) {}
}
