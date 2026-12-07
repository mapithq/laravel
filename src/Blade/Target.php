<?php

namespace AbdullahDheir\Mapit\Blade;

/** Where a link or form points, as far as the source says. */
final readonly class Target
{
    public const NAME = 'name';

    public const URI = 'uri';

    public const ACTION = 'action';

    public const DYNAMIC = 'dynamic';

    public function __construct(
        public string $kind,
        public ?string $value = null,
        public ?string $params = null,
    ) {}
}
