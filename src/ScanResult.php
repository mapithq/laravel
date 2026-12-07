<?php

namespace AbdullahDheir\Mapit;

use AbdullahDheir\Mapit\Graph\Graph;

final readonly class ScanResult
{
    /** @param  array<string, mixed>  $metadata  schema section 2, without the graph-derived counts */
    public function __construct(
        public Graph $graph,
        public array $metadata,
    ) {}
}
