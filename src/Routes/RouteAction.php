<?php

namespace AbdullahDheir\Mapit\Routes;

/**
 * What a route runs: a controller method, a closure, or something that cannot be
 * resolved statically (then no `handled_by` edge is emitted, never a guess).
 */
final readonly class RouteAction
{
    private function __construct(
        public string $kind,
        public ?string $class = null,
        public ?string $method = null,
        /** Location of the method or closure, relative to the app root. */
        public ?string $file = null,
        public ?int $line = null,
        public bool $inferred = false,
    ) {}

    public static function controller(string $class, string $method, ?string $file = null, ?int $line = null, bool $inferred = false): self
    {
        return new self('controller', ltrim($class, '\\'), $method, $file, $line, $inferred);
    }

    public static function closure(string $file, int $line): self
    {
        return new self('closure', file: $file, line: $line);
    }

    public static function unresolved(): self
    {
        return new self('unresolved');
    }

    public function isResolved(): bool
    {
        return $this->kind !== 'unresolved';
    }

    public function isClosure(): bool
    {
        return $this->kind === 'closure';
    }

    /** `controller_action:<FQCN>@<method>` or `controller_action:closure@<file>:<line>`; null when unresolved. */
    public function nodeId(): ?string
    {
        return match ($this->kind) {
            'controller' => "controller_action:{$this->class}@{$this->method}",
            'closure' => "controller_action:closure@{$this->file}:{$this->line}",
            default => null,
        };
    }

    public function withLocation(?string $file, ?int $line): self
    {
        return new self($this->kind, $this->class, $this->method, $file, $line, $this->inferred);
    }
}
