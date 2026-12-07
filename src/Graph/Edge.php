<?php

namespace AbdullahDheir\Mapit\Graph;

final readonly class Edge
{
    /**
     * @param  list<Evidence>  $evidence
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        public string $from,
        public string $to,
        public EdgeType $type,
        public Confidence $confidence,
        public array $evidence,
        public array $meta = [],
    ) {
        $fromType = NodeType::fromId($from);
        $toType = NodeType::fromId($to);

        if (! in_array($fromType, $type->allowedFrom(), true) || ! in_array($toType, $type->allowedTo(), true)) {
            throw new \InvalidArgumentException(
                "Edge '{$type->value}' cannot go from {$fromType->value} to {$toType->value} (see docs/graph-schema.md section 8)."
            );
        }
        if ($evidence === []) {
            throw new \InvalidArgumentException("Edge {$from} -> {$to} needs at least one piece of evidence.");
        }
    }

    /**
     * `<from>|<type>|<to>`, plus `#<from_method>><method>` when either is set,
     * or `#<name>` for `relates_to` and `#<column>` for `references` (two relations
     * or foreign keys may join the same pair).
     * Derived, never stored. Never split it: node ids may contain `|`.
     */
    public function id(): string
    {
        return $this->buildId($this->from, $this->to);
    }

    /** Same as id() but with ids lower-cased where PHP compares them case-insensitively. */
    public function canonicalId(): string
    {
        return $this->buildId(Node::canonicalId($this->from), Node::canonicalId($this->to));
    }

    public function withEndpoints(string $from, string $to): self
    {
        return new self($from, $to, $this->type, $this->confidence, $this->evidence, $this->meta);
    }

    /** Merges two sightings of the same edge into a new one. Neither input changes. */
    public function mergeWith(self $other): self
    {
        if ($this->canonicalId() !== $other->canonicalId()) {
            throw new \InvalidArgumentException("Cannot merge different edges '{$this->id()}' and '{$other->id()}'.");
        }

        [$winner, $loser] = $this->outranks($other) ? [$this, $other] : [$other, $this];

        return new self(
            $winner->from,
            $winner->to,
            $winner->type,
            Confidence::strongest($this->confidence, $other->confidence),
            Merge::evidence($this->evidence, $other->evidence),
            Merge::meta($winner->meta, $loser->meta),
        );
    }

    private function outranks(self $other): bool
    {
        $byExtractor = Precedence::compareEvidence($this->evidence, $other->evidence);
        if ($byExtractor !== 0) {
            return $byExtractor < 0;
        }

        return strcmp(serialize([$this->from, $this->to, $this->meta]), serialize([$other->from, $other->to, $other->meta])) <= 0;
    }

    private function buildId(string $from, string $to): string
    {
        $id = "{$from}|{$this->type->value}|{$to}";
        $fromMethod = $this->meta['from_method'] ?? null;
        $method = $this->meta['method'] ?? null;

        $key = match ($this->type) {
            EdgeType::RelatesTo => $this->meta['name'] ?? null,
            EdgeType::References => $this->meta['column'] ?? null,
            default => null,
        };

        if ($key !== null) {
            $id .= '#'.$key;
        } elseif ($fromMethod !== null || $method !== null) {
            $id .= '#'.$fromMethod.'>'.$method;
        }

        return $id;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'confidence' => $this->confidence->value,
            'evidence' => array_map(fn (Evidence $e) => $e->toArray(), $this->evidence),
            'from' => $this->from,
            'id' => $this->id(),
            'meta' => $this->meta,
            'to' => $this->to,
            'type' => $this->type->value,
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['from'],
            $data['to'],
            EdgeType::from($data['type']),
            Confidence::from($data['confidence']),
            array_map(Evidence::fromArray(...), $data['evidence'] ?? []),
            $data['meta'] ?? [],
        );
    }
}
