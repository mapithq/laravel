<?php

namespace AbdullahDheir\Mapit\Controllers;

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\EdgeType;

/** One fact a method body states: the edge to draw and where it says so. */
final readonly class Finding
{
    /**
     * @param  array<string, mixed>  $meta  edge meta, without `from_method`
     * @param  array<string, mixed>  $nodeMeta
     */
    public function __construct(
        public EdgeType $type,
        public string $target,
        public string $label,
        public string $file,
        public int $line,
        public array $meta = [],
        public Confidence $confidence = Confidence::Certain,
        public array $nodeMeta = [],
        /** A service method to analyse next, as [class, method]. */
        public ?array $follow = null,
    ) {}
}
