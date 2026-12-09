<?php

namespace AbdullahDheir\Mapit\Inertia\Scan;

/**
 * A small JavaScript / TypeScript lexer: enough to tell code from strings, comments, template
 * literals and regular expressions, so a scan for calls never reads one inside the other.
 * It does not parse. JSX is not understood here.
 *
 * A token is `[type, value, line, start, end, dynamic]`:
 * `id`, `num`, `p` (punctuation, with `=>`, `?.` and `...` as one), `str` (the unescaped
 * text), `tpl` (a template literal: static text with `{}` for each `${...}`, `dynamic`
 * true when there is at least one) and `re`.
 */
final class JsLexer
{
    public const ID = 'id';

    public const NUM = 'num';

    public const P = 'p';

    public const STR = 'str';

    public const TPL = 'tpl';

    public const RE = 're';

    /** After one of these a `/` starts a regular expression. */
    private const REGEX_AFTER_WORD = ['return', 'typeof', 'case', 'in', 'of', 'delete', 'void', 'throw', 'new', 'else', 'do', 'yield', 'await'];

    /** @return list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}> */
    public static function tokens(string $source, int $firstLine = 1): array
    {
        $tokens = [];
        $length = strlen($source);
        $line = $firstLine;
        $i = 0;

        while ($i < $length) {
            $char = $source[$i];

            if ($char === "\n") {
                $line++;
                $i++;

                continue;
            }
            if (ctype_space($char)) {
                $i++;

                continue;
            }
            if ($char === '/' && ($source[$i + 1] ?? '') === '/') {
                $end = strpos($source, "\n", $i);
                $i = $end === false ? $length : $end;

                continue;
            }
            if ($char === '/' && ($source[$i + 1] ?? '') === '*') {
                $end = strpos($source, '*/', $i + 2);
                $end = $end === false ? $length : $end + 2;
                $line += substr_count($source, "\n", $i, $end - $i);
                $i = $end;

                continue;
            }
            if (self::isIdStart($char)) {
                $start = $i;
                while ($i < $length && self::isIdPart($source[$i])) {
                    $i++;
                }
                $tokens[] = [self::ID, substr($source, $start, $i - $start), $line, $start, $i, false];

                continue;
            }
            if (ctype_digit($char)) {
                $start = $i;
                while ($i < $length && (ctype_alnum($source[$i]) || $source[$i] === '.' || $source[$i] === '_')) {
                    $i++;
                }
                $tokens[] = [self::NUM, substr($source, $start, $i - $start), $line, $start, $i, false];

                continue;
            }
            if ($char === '"' || $char === "'") {
                [$value, $end] = self::string($source, $i);
                $tokens[] = [self::STR, $value, $line, $i, $end, false];
                $line += substr_count($source, "\n", $i, $end - $i);
                $i = $end;

                continue;
            }
            if ($char === '`') {
                [$pattern, $end, $dynamic] = self::template($source, $i);
                $tokens[] = [self::TPL, $pattern, $line, $i, $end, $dynamic];
                $line += substr_count($source, "\n", $i, $end - $i);
                $i = $end;

                continue;
            }
            if ($char === '/' && self::regexAllowed($tokens)) {
                $end = self::regex($source, $i);
                $tokens[] = [self::RE, substr($source, $i, $end - $i), $line, $i, $end, false];
                $i = $end;

                continue;
            }

            $two = substr($source, $i, 2);
            $three = substr($source, $i, 3);
            if ($three === '...') {
                $tokens[] = [self::P, '...', $line, $i, $i + 3, false];
                $i += 3;
            } elseif ($two === '=>' || ($two === '?.' && ! ctype_digit($source[$i + 2] ?? ''))) {
                $tokens[] = [self::P, $two, $line, $i, $i + 2, false];
                $i += 2;
            } else {
                $tokens[] = [self::P, $char, $line, $i, $i + 1, false];
                $i++;
            }
        }

        return $tokens;
    }

    private static function isIdStart(string $char): bool
    {
        return ctype_alpha($char) || $char === '_' || $char === '$' || ord($char) >= 128;
    }

    private static function isIdPart(string $char): bool
    {
        return ctype_alnum($char) || $char === '_' || $char === '$' || ord($char) >= 128;
    }

    /** @return array{0: string, 1: int} the unescaped text and the offset after the closing quote */
    private static function string(string $source, int $at): array
    {
        $quote = $source[$at];
        $length = strlen($source);
        $value = '';
        for ($i = $at + 1; $i < $length; $i++) {
            $char = $source[$i];
            if ($char === '\\') {
                $next = $source[++$i] ?? '';
                $value .= match ($next) {
                    'n' => "\n", 't' => "\t", 'r' => "\r", default => $next,
                };

                continue;
            }
            if ($char === $quote || $char === "\n") {
                return [$value, $i + 1];
            }
            $value .= $char;
        }

        return [$value, $length];
    }

    /** @return array{0: string, 1: int, 2: bool} static text with `{}` for each `${...}`, the end offset, whether any */
    private static function template(string $source, int $at): array
    {
        $length = strlen($source);
        $pattern = '';
        $dynamic = false;
        for ($i = $at + 1; $i < $length; $i++) {
            $char = $source[$i];
            if ($char === '\\') {
                $pattern .= $source[++$i] ?? '';

                continue;
            }
            if ($char === '`') {
                return [$pattern, $i + 1, $dynamic];
            }
            if ($char === '$' && ($source[$i + 1] ?? '') === '{') {
                $i = self::skipExpression($source, $i + 2) - 1;
                $pattern .= '{}';
                $dynamic = true;

                continue;
            }
            $pattern .= $char;
        }

        return [$pattern, $length, $dynamic];
    }

    /** The offset after the `}` that closes a `${`, whatever strings and templates are inside. */
    private static function skipExpression(string $source, int $from): int
    {
        $length = strlen($source);
        $depth = 1;
        for ($i = $from; $i < $length; $i++) {
            $char = $source[$i];
            if ($char === '"' || $char === "'") {
                $i = self::string($source, $i)[1] - 1;
            } elseif ($char === '`') {
                $i = self::template($source, $i)[1] - 1;
            } elseif ($char === '{') {
                $depth++;
            } elseif ($char === '}' && --$depth === 0) {
                return $i + 1;
            }
        }

        return $length;
    }

    /** @param  list<array{0: string, 1: string}>  $tokens */
    private static function regexAllowed(array $tokens): bool
    {
        $previous = $tokens[count($tokens) - 1] ?? null;
        if ($previous === null) {
            return true;
        }

        return match ($previous[0]) {
            self::P => ! in_array($previous[1], [')', ']', '}'], true),
            self::ID => in_array($previous[1], self::REGEX_AFTER_WORD, true),
            default => false,
        };
    }

    private static function regex(string $source, int $at): int
    {
        $length = strlen($source);
        $inClass = false;
        for ($i = $at + 1; $i < $length; $i++) {
            $char = $source[$i];
            if ($char === '\\') {
                $i++;
            } elseif ($char === '[') {
                $inClass = true;
            } elseif ($char === ']') {
                $inClass = false;
            } elseif ($char === '/' && ! $inClass) {
                $i++;
                while ($i < $length && ctype_alpha($source[$i])) {
                    $i++;
                }

                return $i;
            } elseif ($char === "\n") {
                break;
            }
        }

        return $at + 1; // not a regex after all: a lone slash
    }
}
