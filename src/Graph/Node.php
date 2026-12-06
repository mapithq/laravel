<?php

namespace AbdullahDheir\Mapit\Graph;

final readonly class Node
{
    /**
     * @param  array<string, mixed>  $meta
     * @param  list<Evidence>  $evidence
     */
    public function __construct(
        public string $id,
        public NodeType $type,
        public string $label,
        public ?string $file,
        public ?int $line,
        public array $meta,
        public Confidence $confidence,
        public array $evidence,
    ) {
        if (! str_starts_with($id, $type->prefix()) || strlen($id) === strlen($type->prefix())) {
            throw new \InvalidArgumentException("Node id '{$id}' does not match type '{$type->value}'.");
        }
        if (($file === null) !== ($line === null)) {
            throw new \InvalidArgumentException("Node '{$id}': file and line must both be set or both be null.");
        }
        if ($line !== null && $line < 1) {
            throw new \InvalidArgumentException("Node '{$id}': line must be >= 1.");
        }
        if ($evidence === []) {
            throw new \InvalidArgumentException("Node '{$id}' needs at least one piece of evidence.");
        }
    }

    /**
     * Key used to match the same node across extractors. Class names are
     * case-insensitive in PHP, so class-keyed ids are lower-cased.
     * Closure actions (`closure@file:line`) are not class names.
     */
    public static function canonicalId(string $id): string
    {
        $type = NodeType::fromId($id);

        if ($type->isClassKeyed() && ! str_starts_with($id, $type->prefix().'closure@')) {
            return strtolower($id);
        }

        return $id;
    }

    /** Merges two sightings of the same node into a new one. Neither input changes. */
    public function mergeWith(self $other): self
    {
        if (self::canonicalId($this->id) !== self::canonicalId($other->id)) {
            throw new \InvalidArgumentException("Cannot merge different nodes '{$this->id}' and '{$other->id}'.");
        }

        [$winner, $loser] = $this->outranks($other) ? [$this, $other] : [$other, $this];

        return new self(
            $winner->id,
            $winner->type,
            $winner->label,
            $winner->file,
            $winner->line,
            Merge::meta($winner->meta, $loser->meta),
            Confidence::strongest($this->confidence, $other->confidence),
            Merge::evidence($this->evidence, $other->evidence),
        );
    }

    /** A node that defines itself (has a file) beats a pure reference; then extractor precedence. */
    private function outranks(self $other): bool
    {
        $defines = $this->file !== null;
        if ($defines !== ($other->file !== null)) {
            return $defines;
        }

        $byExtractor = Precedence::compareEvidence($this->evidence, $other->evidence);
        if ($byExtractor !== 0) {
            return $byExtractor < 0;
        }

        // Full tie: pick deterministically so merging is commutative.
        $mine = [$this->file, $this->line, $this->label, $this->id];
        $theirs = [$other->file, $other->line, $other->label, $other->id];

        return strcmp(serialize($mine), serialize($theirs)) <= 0;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'confidence' => $this->confidence->value,
            'evidence' => array_map(fn (Evidence $e) => $e->toArray(), $this->evidence),
            'file' => $this->file,
            'id' => $this->id,
            'label' => $this->label,
            'line' => $this->line,
            'meta' => $this->meta,
            'type' => $this->type->value,
        ];
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            NodeType::from($data['type']),
            $data['label'],
            $data['file'] ?? null,
            $data['line'] ?? null,
            $data['meta'] ?? [],
            Confidence::from($data['confidence']),
            array_map(Evidence::fromArray(...), $data['evidence'] ?? []),
        );
    }
}
