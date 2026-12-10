<?php

namespace AbdullahDheir\Mapit\Doctor;

/** One thing `mapit:doctor` reports, as listed in `metadata.problems`. */
final readonly class Problem
{
    /**
     * @param  string  $code  which check found it, e.g. `broken_link`
     * @param  string|null  $file  relative to the app root, where to look
     * @param  string|null  $node  the graph node it is about, when there is one
     */
    public function __construct(
        public string $code,
        public Severity $severity,
        public string $message,
        public ?string $file,
        public ?int $line,
        public string $fix,
        public ?string $node = null,
    ) {}

    /** Most severe first, then by check and place, so the report is stable. */
    public static function compare(self $a, self $b): int
    {
        return $a->severity->rank() <=> $b->severity->rank()
            ?: strcmp($a->code, $b->code)
            ?: strcmp((string) $a->file, (string) $b->file)
            ?: $a->line <=> $b->line
            ?: strcmp($a->message, $b->message);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'code' => $this->code,
            'severity' => $this->severity->value,
            'message' => $this->message,
            'file' => $this->file,
            'line' => $this->line,
            'fix' => $this->fix,
            'node' => $this->node,
        ], static fn ($v): bool => $v !== null);
    }
}
