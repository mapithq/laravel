<?php

namespace Mapit\Resolve;

use Mapit\Graph\Graph;

final readonly class ResolveResult
{
    /** @param  list<UnresolvedReference>  $unresolved  sorted by kind, then id */
    public function __construct(
        public Graph $graph,
        public array $unresolved,
    ) {}
}
