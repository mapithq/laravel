<?php

namespace AbdullahDheir\Mapit\Impact;

use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;

/**
 * Turns what a person types into nodes. The first reading that matches anything
 * wins: node id, route name, file, class, table, short class name.
 */
final class TargetResolver
{
    /**
     * @param  string  $root  absolute path of the app, so an absolute file path can be matched
     * @return list<array{id: string, method: string|null}> sorted by id; empty when nothing matches
     *
     * @throws AmbiguousTarget
     */
    public function resolve(string $target, Graph $graph, string $root): array
    {
        $target = trim($target);
        if ($target === '') {
            return [];
        }

        if (NodeType::tryFrom(strstr($target, ':', true) ?: '') !== null && ($node = $graph->node($target)) !== null) {
            return $this->starts([$node]);
        }

        $nodes = $graph->nodes();

        $named = array_filter($nodes, static fn (Node $n): bool => $n->type === NodeType::Route && ($n->meta['name'] ?? null) === $target);
        if ($named !== []) {
            return $this->starts($named);
        }

        $path = $this->relative($target, $root);
        $inFile = array_filter($nodes, static fn (Node $n): bool => $n->file === $path);
        if ($inFile !== []) {
            return $this->starts($inFile);
        }

        [$class, $method] = array_pad(explode('@', ltrim($target, '\\'), 2), 2, null);

        $exact = $this->ofClass($nodes, $class, $method, short: false);
        if ($exact !== []) {
            return $exact;
        }

        $table = $graph->node('table:'.$target);
        if ($table !== null) {
            return $this->starts([$table]);
        }

        return $this->ofClass($nodes, $class, $method, short: true);
    }

    /**
     * @param  list<Node>  $nodes
     * @return list<array{id: string, method: string|null}>
     *
     * @throws AmbiguousTarget
     */
    private function ofClass(array $nodes, string $class, ?string $method, bool $short): array
    {
        $found = [];
        $classes = [];
        foreach ($nodes as $node) {
            if (! $node->type->isClassKeyed()) {
                continue;
            }
            [$name, $action] = array_pad(explode('@', substr($node->id, strlen($node->type->prefix())), 2), 2, null);
            if ($name === 'closure') {
                continue;
            }
            $compared = $short ? substr(strrchr('\\'.$name, '\\') ?: '', 1) : $name;
            if (strcasecmp($compared, $class) !== 0) {
                continue;
            }
            // A controller action is one method; any other class node covers them all.
            if ($action !== null && $method !== null && strcasecmp($action, $method) !== 0) {
                continue;
            }
            $found[] = ['id' => $node->id, 'method' => $action === null ? $method : null];
            $classes[strtolower($name)] = $name;
        }

        if (count($classes) > 1) {
            $candidates = array_values($classes);
            sort($candidates, SORT_STRING);

            throw new AmbiguousTarget($candidates);
        }

        return $found;
    }

    /**
     * @param  array<Node>  $nodes
     * @return list<array{id: string, method: null}>
     */
    private function starts(array $nodes): array
    {
        return array_values(array_map(static fn (Node $n): array => ['id' => $n->id, 'method' => null], $nodes));
    }

    /** The form node files use: relative to the app root, with forward slashes. */
    private function relative(string $path, string $root): string
    {
        $path = str_replace('\\', '/', $path);
        $root = rtrim(str_replace('\\', '/', $root), '/').'/';
        if (str_starts_with($path, $root)) {
            $path = substr($path, strlen($root));
        }

        return str_starts_with($path, './') ? substr($path, 2) : $path;
    }
}
