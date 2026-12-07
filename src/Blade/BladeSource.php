<?php

namespace AbdullahDheir\Mapit\Blade;

/**
 * A view's text with everything that is not markup blanked out. Newlines and byte
 * offsets are kept, so a position in `$code` is the same position in the file and
 * line numbers stay exact.
 */
final class BladeSource
{
    private const HIDDEN = '/\{\{--.*?--\}\}|<!--.*?-->|(?<!@)@verbatim\b.*?@endverbatim|(?<!@)@php\b(?!\s*\().*?@endphp|<\?(?:php|=).*?(?:\?>|\z)|<(script|style)\b[^>]*>\K.*?(?=<\/\1>)|@@\w*/s';

    public readonly string $code;

    /** @var list<string> */
    private readonly array $lines;

    /** @var list<int> byte offset of each newline */
    private readonly array $breaks;

    public function __construct(string $original)
    {
        $this->lines = explode("\n", $original);
        $this->code = preg_replace_callback(
            self::HIDDEN,
            static fn (array $m): string => preg_replace('/[^\n]/', ' ', $m[0]),
            $original,
        ) ?? $original;

        preg_match_all('/\n/', $original, $matches, PREG_OFFSET_CAPTURE);
        $this->breaks = array_column($matches[0], 1);
    }

    public function line(int $offset): int
    {
        $low = 0;
        $high = count($this->breaks);
        while ($low < $high) {
            $mid = intdiv($low + $high, 2);
            $this->breaks[$mid] < $offset ? $low = $mid + 1 : $high = $mid;
        }

        return $low + 1;
    }

    public function text(int $line): string
    {
        return $this->lines[$line - 1] ?? '';
    }
}
