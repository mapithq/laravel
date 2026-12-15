<?php

namespace Mapit\Blade;

/**
 * A view's text with everything that is not markup blanked out. Newlines and byte
 * offsets are kept, so a position in `$code` is the same position in the file and
 * line numbers stay exact.
 *
 * `$labelCode` is the same text with Blade's `@@name` escapes left in, because they are printed and
 * a label shows them.
 */
final class BladeSource
{
    private const HIDDEN = '\{\{--.*?--\}\}|<!--.*?-->|(?<!@)@verbatim\b.*?@endverbatim|(?<!@)@php\b(?!\s*\().*?@endphp|<\?(?:php|=).*?(?:\?>|\z)|<(script|style)\b[^>]*>\K.*?(?=<\/\1>)';

    public readonly string $code;

    public readonly string $labelCode;

    /** @var list<string> */
    private readonly array $lines;

    /** @var list<int> byte offset of each newline */
    private readonly array $breaks;

    public function __construct(string $original)
    {
        $this->lines = explode("\n", $original);
        $blank = static fn (array $m): string => preg_replace('/[^\n]/', ' ', $m[0]);
        $this->code = preg_replace_callback('/'.self::HIDDEN.'|@@\w*/s', $blank, $original) ?? $original;
        $this->labelCode = preg_replace_callback('/'.self::HIDDEN.'/s', $blank, $original) ?? $original;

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
