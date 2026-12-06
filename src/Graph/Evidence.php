<?php

namespace AbdullahDheir\Mapit\Graph;

final readonly class Evidence
{
    private const MAX_SNIPPET = 120;

    public string $snippet;

    public function __construct(
        public string $file,
        public int $line,
        public string $extractor,
        string $snippet,
    ) {
        if ($line < 1) {
            throw new \InvalidArgumentException("Evidence line must be >= 1, got {$line}.");
        }

        $this->snippet = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $snippet)), 0, self::MAX_SNIPPET);
    }

    /** Identity used to dedupe evidence (the snippet is not part of it). */
    public function key(): string
    {
        return "{$this->file}|{$this->line}|{$this->extractor}";
    }

    /** Sort order: (file, line, extractor), bytewise. */
    public static function compare(self $a, self $b): int
    {
        return strcmp($a->file, $b->file)
            ?: $a->line <=> $b->line
            ?: strcmp($a->extractor, $b->extractor);
    }

    /** @return array{extractor: string, file: string, line: int, snippet: string} */
    public function toArray(): array
    {
        return [
            'extractor' => $this->extractor,
            'file' => $this->file,
            'line' => $this->line,
            'snippet' => $this->snippet,
        ];
    }

    /** @param array{file: string, line: int, extractor: string, snippet?: string} $data */
    public static function fromArray(array $data): self
    {
        return new self($data['file'], $data['line'], $data['extractor'], $data['snippet'] ?? '');
    }
}
