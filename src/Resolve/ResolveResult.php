<?php

namespace AbdullahDheir\Mapit\Resolve;

use AbdullahDheir\Mapit\Graph\Graph;

final readonly class ResolveResult
{
    /** @param  list<UnresolvedReference>  $unresolved  sorted by kind, then id */
    public function __construct(
        public Graph $graph,
        public array $unresolved,
    ) {}
}
