<?php

namespace AbdullahDheir\Mapit\Doctor;

use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Support\ProjectFiles;

/** What every check reads: the resolved graph with its edges indexed both ways. */
final class GraphIndex
{
    /** @var array<string, list<Edge>> by canonical node id */
    private array $in = [];

    /** @var array<string, list<Edge>> */
    private array $out = [];

    /** @var array<string, list<Node>> by type */
    private array $byType = [];

    /**
     * @param  list<array<string, mixed>>  $unresolved  `metadata.unresolved`
     * @param  ProjectFiles|null  $files  the scanned app, for the checks that look for what the graph leaves out
     */
    public function __construct(
        public readonly Graph $graph,
        public readonly array $unresolved = [],
        public readonly ?ProjectFiles $files = null,
    ) {
        foreach ($graph->edges() as $edge) {
            $this->out[Node::canonicalId($edge->from)][] = $edge;
            $this->in[Node::canonicalId($edge->to)][] = $edge;
        }
        foreach ($graph->nodes() as $node) {
            $this->byType[$node->type->value][] = $node;
        }
    }

    /** @return list<Node> sorted by id */
    public function nodes(NodeType $type): array
    {
        return $this->byType[$type->value] ?? [];
    }

    /** @return list<Edge> */
    public function incoming(string $id, EdgeType ...$types): array
    {
        return $this->filter($this->in[Node::canonicalId($id)] ?? [], $types);
    }

    /** @return list<Edge> */
    public function outgoing(string $id, EdgeType ...$types): array
    {
        return $this->filter($this->out[Node::canonicalId($id)] ?? [], $types);
    }

    /**
     * @param  list<Edge>  $edges
     * @param  array<EdgeType>  $types
     * @return list<Edge>
     */
    private function filter(array $edges, array $types): array
    {
        return $types === [] ? $edges : array_values(array_filter($edges, static fn (Edge $e): bool => in_array($e->type, $types, true)));
    }
}
