<?php

namespace AbdullahDheir\Mapit\Extractors;

use AbdullahDheir\Mapit\Controllers\ChainWalker;
use AbdullahDheir\Mapit\Controllers\ClassKinds;
use AbdullahDheir\Mapit\Controllers\QueueMeta;
use AbdullahDheir\Mapit\Detect\Stack;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * Notifications (with their `via()` channels) and mailables. Where they are sent is
 * `MethodAnalyzer`'s `dispatches` (ADR 0019).
 *
 * Nodes: `notification`, `mailable`.
 */
final class NotificationExtractor implements Extractor
{
    private const NAME = 'NotificationExtractor';

    public function supports(Stack $stack): bool
    {
        return true;
    }

    public function extract(ProjectFiles $files, Graph $graph): void
    {
        $walker = new ChainWalker($files, $graph, self::NAME);
        foreach ($files->app() as $file) {
            foreach ((new NodeFinder)->findInstanceOf($files->stmts($file), Stmt\Class_::class) as $class) {
                $name = $class->namespacedName?->toString();
                $type = $name === null || $class->isAbstract() ? null : match ($walker->kinds->of($name)) {
                    ClassKinds::NOTIFICATION => NodeType::Notification,
                    ClassKinds::MAILABLE => NodeType::Mailable,
                    default => null,
                };
                if ($type === null) {
                    continue;
                }
                $line = $class->name->getStartLine();
                $meta = QueueMeta::of($walker->kinds, $walker->locator, $name);
                if ($type === NodeType::Notification) {
                    $meta += $this->channels($walker, $name);
                }
                $graph->addNode(new Node(
                    $type->prefix().$name, $type, $class->name->toString(), $file, $line, $meta,
                    Confidence::Certain, [$walker->evidence($file, $line)],
                ));
            }
        }
    }

    /** @return array{channels?: list<string>, channels_partial?: true} */
    private function channels(ChainWalker $walker, string $class): array
    {
        $via = $walker->analyzer->find($class, 'via');
        if ($via === null) {
            return [];
        }

        $channels = [];
        $partial = false;
        foreach ((new NodeFinder)->findInstanceOf($via['node']->stmts ?? [], Stmt\Return_::class) as $return) {
            if (! $return->expr instanceof Expr\Array_) {
                $partial = true;

                continue;
            }
            foreach ($return->expr->items as $item) {
                $channel = $item->value instanceof Scalar\String_ ? $item->value->value : ClassKinds::classConstant($item->value);
                if ($channel === null || $item->unpack) {
                    $partial = true;
                } else {
                    $channels[$channel] = true;
                }
            }
        }
        $channels = array_keys($channels);
        sort($channels, SORT_STRING);

        return ['channels' => $channels] + ($partial ? ['channels_partial' => true] : []);
    }
}
