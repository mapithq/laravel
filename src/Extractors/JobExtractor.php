<?php

namespace Mapit\Extractors;

use Mapit\Controllers\ChainWalker;
use Mapit\Controllers\ClassKinds;
use Mapit\Controllers\QueueMeta;
use Mapit\Detect\Stack;
use Mapit\Graph\Confidence;
use Mapit\Graph\Graph;
use Mapit\Graph\Node;
use Mapit\Graph\NodeType;
use Mapit\Support\ProjectFiles;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * Jobs and what their `handle()` does (ADR 0019).
 *
 * Nodes: `job` (defined here). Edges: those of `ChainWalker`.
 */
final class JobExtractor implements Extractor
{
    private const NAME = 'JobExtractor';

    public function supports(Stack $stack): bool
    {
        return true;
    }

    public function extract(ProjectFiles $files, Graph $graph): void
    {
        $walker = new ChainWalker($files, $graph, self::NAME);
        $queue = [];
        foreach ($files->app() as $file) {
            foreach ((new NodeFinder)->findInstanceOf($files->stmts($file), Stmt\Class_::class) as $class) {
                $name = $class->namespacedName?->toString();
                if ($name === null || $class->isAbstract() || $walker->kinds->of($name) !== ClassKinds::JOB) {
                    continue;
                }
                $line = $class->name->getStartLine();
                $graph->addNode(new Node(
                    "job:{$name}", NodeType::Job, $class->name->toString(), $file, $line,
                    QueueMeta::of($walker->kinds, $walker->locator, $name), Confidence::Certain, [$walker->evidence($file, $line)],
                ));
                $queue += $walker->emit("job:{$name}", 'handle', $walker->analyzer->method($name, 'handle'));
            }
        }
        $walker->follow($queue);
    }
}
