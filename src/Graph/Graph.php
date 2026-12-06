<?php

namespace AbdullahDheir\Mapit\Graph;

/**
 * Collects nodes and edges from independent extractors, merging duplicates as
 * they are added (docs/graph-schema.md section 10). It is the only mutable class
 * in this namespace; everything it holds is an immutable value object.
 */
final class Graph
{
    public const SCHEMA_VERSION = 1;

    /** @var array<string, Node> keyed by Node::canonicalId() */
    private array $nodes = [];

    /** @var array<string, Edge> keyed by Edge::canonicalId() */
    private array $edges = [];

    public function addNode(Node $node): self
    {
        $key = Node::canonicalId($node->id);
        $this->nodes[$key] = isset($this->nodes[$key]) ? $this->nodes[$key]->mergeWith($node) : $node;

        return $this;
    }

    public function addEdge(Edge $edge): self
    {
        $key = $edge->canonicalId();
        $this->edges[$key] = isset($this->edges[$key]) ? $this->edges[$key]->mergeWith($edge) : $edge;

        return $this;
    }

    public function node(string $id): ?Node
    {
        return $this->nodes[Node::canonicalId($id)] ?? null;
    }

    /** @return list<Node> sorted by id, bytewise */
    public function nodes(): array
    {
        $nodes = array_values($this->nodes);
        usort($nodes, static fn (Node $a, Node $b) => strcmp($a->id, $b->id));

        return $nodes;
    }

    /**
     * Sorted by id, bytewise. Endpoints use the declared casing of their node.
     *
     * @return list<Edge>
     */
    public function edges(): array
    {
        $edges = array_map(function (Edge $edge): Edge {
            $from = $this->node($edge->from)?->id ?? $edge->from;
            $to = $this->node($edge->to)?->id ?? $edge->to;

            return $from === $edge->from && $to === $edge->to ? $edge : $edge->withEndpoints($from, $to);
        }, array_values($this->edges));

        usort($edges, static fn (Edge $a, Edge $b) => strcmp($a->id(), $b->id()));

        return $edges;
    }

    /** @return array{edges: int, edges_by_type: array<string, int>, inferred_edges: int, nodes: int, nodes_by_type: array<string, int>} */
    public function stats(): array
    {
        $nodesByType = [];
        foreach ($this->nodes as $node) {
            $nodesByType[$node->type->value] = ($nodesByType[$node->type->value] ?? 0) + 1;
        }

        $edgesByType = [];
        $inferred = 0;
        foreach ($this->edges as $edge) {
            $edgesByType[$edge->type->value] = ($edgesByType[$edge->type->value] ?? 0) + 1;
            $inferred += $edge->confidence === Confidence::Inferred ? 1 : 0;
        }

        ksort($nodesByType, SORT_STRING);
        ksort($edgesByType, SORT_STRING);

        return [
            'edges' => count($this->edges),
            'edges_by_type' => $edgesByType,
            'inferred_edges' => $inferred,
            'nodes' => count($this->nodes),
            'nodes_by_type' => $nodesByType,
        ];
    }

    /**
     * Rebuilds a graph from the JSON shape (`nodes`, `edges`, optional `schema_version`).
     * Edge ids in the input are ignored: they are derived.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $version = $data['schema_version'] ?? self::SCHEMA_VERSION;
        if ($version !== self::SCHEMA_VERSION) {
            throw new \InvalidArgumentException(
                "Unsupported graph schema_version {$version} (this Mapit reads ".self::SCHEMA_VERSION.'). Upgrade Mapit.'
            );
        }

        $graph = new self;
        foreach ($data['nodes'] ?? [] as $node) {
            $graph->addNode(Node::fromArray($node));
        }
        foreach ($data['edges'] ?? [] as $edge) {
            $graph->addEdge(Edge::fromArray($edge));
        }

        return $graph;
    }
}
