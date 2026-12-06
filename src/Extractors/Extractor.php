<?php

namespace AbdullahDheir\Mapit\Extractors;

use AbdullahDheir\Mapit\Detect\Stack;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;

/**
 * One layer of the map (routes, controllers, models, ...). Extractors are
 * independent and pure: they read the app only through `ProjectFiles`, write only
 * through `Graph::addNode()` / `addEdge()`, and never coordinate with each other
 * (the graph merges duplicates). Every node and edge they add carries evidence
 * naming the extractor; what cannot be resolved statically becomes an `inferred`
 * edge or is skipped, never guessed silently.
 */
interface Extractor
{
    /** Whether this extractor applies to the detected stack. */
    public function supports(Stack $stack): bool;

    public function extract(ProjectFiles $files, Graph $graph): void;
}
