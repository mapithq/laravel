<?php

namespace AbdullahDheir\Mapit\Inertia\Scan;

/**
 * Finds the JSX elements in a `.jsx` / `.tsx` file. It does not parse JavaScript: it looks for
 * a `<` that starts a tag (one that does not follow an identifier, so `Array<string>` is not
 * one), reads the tag's attributes (strings and balanced `{...}` expressions, strings and
 * template literals inside them included) and pairs it with its closing tag.
 *
 * An element is `['name', 'attrs', 'line', 'parent', 'text', 'index', 'start', 'before']`. An
 * attribute is `['str'|'expr'|'flag', value]`. `before` is the source just before the tag, for
 * the `{condition && (` the tag sits behind.
 */
final class JsxScanner
{
    /** @return list<array{name: string, attrs: array<string, array{0: string, 1: string}>, line: int, parent: int|null, text: string, index: int, start: int, before: string}> */
    public static function elements(string $source): array
    {
        $elements = [];
        /** @var list<array{0: int, 1: string, 2: int}> $open index, name, offset after the opening tag */
        $open = [];
        $length = strlen($source);

        for ($i = 0; $i < $length; $i++) {
            if ($source[$i] !== '<') {
                continue;
            }
            if (preg_match('/\G<\/([A-Za-z][\w.:-]*)?\s*>/', $source, $close, 0, $i)) {
                $name = $close[1] ?? '';
                for ($k = count($open) - 1; $k >= 0; $k--) {
                    if ($open[$k][1] === $name) {
                        if ($open[$k][0] >= 0) {
                            $elements[$open[$k][0]]['text'] = self::text(substr($source, $open[$k][2], $i - $open[$k][2]));
                        }
                        array_splice($open, $k);
                        break;
                    }
                }
                $i += strlen($close[0]) - 1;

                continue;
            }
            // `Array<string>`, `useRef<Form>`: a `<` right after a name is a type, not a tag.
            $previous = $i === 0 ? '' : $source[$i - 1];
            if ($previous !== '' && (ctype_alnum($previous) || in_array($previous, ['_', '$', ')', ']'], true))) {
                continue;
            }
            if (preg_match('/\G<>/', $source, $fragment, 0, $i)) {
                $open[] = [-1, '', $i + 2];
                $i++;

                continue;
            }
            if (! preg_match('/\G<([A-Za-z][\w.:-]*)(?=[\s>\/])/', $source, $tag, 0, $i)) {
                continue;
            }
            $parsed = self::attributes($source, $i + strlen($tag[0]));
            if ($parsed === null) {
                continue;
            }
            [$attrs, $end, $selfClosing] = $parsed;

            $index = count($elements);
            $parent = null;
            for ($k = count($open) - 1; $k >= 0; $k--) {
                if ($open[$k][0] >= 0) {
                    $parent = $open[$k][0];
                    break;
                }
            }
            $elements[] = [
                'name' => $tag[1], 'attrs' => $attrs, 'line' => substr_count($source, "\n", 0, $i) + 1, 'parent' => $parent,
                'text' => '', 'index' => $index, 'start' => $i, 'before' => substr($source, max(0, $i - 300), min(300, $i)),
            ];
            if (! $selfClosing) {
                $open[] = [$index, $tag[1], $end];
            }
            $i = $end - 1;
        }

        return $elements;
    }

    /**
     * The `{cond && (` or `{cond ? (` just before an element, as `[expression, offset of the {]`.
     *
     * @return array{0: string, 1: int}|null
     */
    public static function condition(string $before): ?array
    {
        if (preg_match('/\{\s*([^{}]+?)\s*(?:&&|\?)\s*\(?\s*$/s', $before, $m, PREG_OFFSET_CAPTURE)) {
            return [trim(preg_replace('/\s+/', ' ', $m[1][0])), $m[0][1]];
        }

        return null;
    }

    /**
     * @return array{0: array<string, array{0: string, 1: string}>, 1: int, 2: bool}|null attributes, the offset after the tag, self-closing
     */
    private static function attributes(string $source, int $i): ?array
    {
        $length = strlen($source);
        $attrs = [];
        while ($i < $length) {
            while ($i < $length && ctype_space($source[$i])) {
                $i++;
            }
            if (substr($source, $i, 2) === '/>') {
                return [$attrs, $i + 2, true];
            }
            if (($source[$i] ?? '') === '>') {
                return [$attrs, $i + 1, false];
            }
            if (($source[$i] ?? '') === '{') { // `{...props}`
                $end = self::closing($source, $i);
                if ($end === null) {
                    return null;
                }
                $inner = trim(substr($source, $i + 1, $end - $i - 1));
                if (str_starts_with($inner, '...')) {
                    $attrs['...'] = ['spread', trim(substr($inner, 3))];
                }
                $i = $end + 1;

                continue;
            }
            if (! preg_match('/\G[A-Za-z_:][\w:.-]*/', $source, $name, 0, $i)) {
                return null;
            }
            $i += strlen($name[0]);
            if (($source[$i] ?? '') !== '=') {
                $attrs[$name[0]] = ['flag', ''];

                continue;
            }
            $i++;
            $char = $source[$i] ?? '';
            if ($char === '"' || $char === "'") {
                $end = strpos($source, $char, $i + 1);
                if ($end === false) {
                    return null;
                }
                $attrs[$name[0]] = ['str', substr($source, $i + 1, $end - $i - 1)];
                $i = $end + 1;
            } elseif ($char === '{') {
                $end = self::closing($source, $i);
                if ($end === null) {
                    return null;
                }
                $attrs[$name[0]] = ['expr', trim(substr($source, $i + 1, $end - $i - 1))];
                $i = $end + 1;
            } else {
                return null;
            }
        }

        return null;
    }

    /** The offset of the `}` that closes the `{` at `$open`, skipping strings, templates and comments. */
    public static function closing(string $source, int $open): ?int
    {
        $length = strlen($source);
        $depth = 0;
        for ($i = $open; $i < $length; $i++) {
            $char = $source[$i];
            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                if (--$depth === 0) {
                    return $i;
                }
            } elseif ($char === '"' || $char === "'") {
                $i = self::skipString($source, $i);
            } elseif ($char === '`') {
                $i = self::skipTemplate($source, $i);
            } elseif ($char === '/' && ($source[$i + 1] ?? '') === '/') {
                $end = strpos($source, "\n", $i);
                $i = $end === false ? $length : $end;
            } elseif ($char === '/' && ($source[$i + 1] ?? '') === '*') {
                $end = strpos($source, '*/', $i + 2);
                $i = $end === false ? $length : $end + 1;
            }
        }

        return null;
    }

    private static function skipString(string $source, int $at): int
    {
        $quote = $source[$at];
        for ($i = $at + 1; $i < strlen($source); $i++) {
            if ($source[$i] === '\\') {
                $i++;
            } elseif ($source[$i] === $quote || $source[$i] === "\n") {
                return $i;
            }
        }

        return strlen($source);
    }

    private static function skipTemplate(string $source, int $at): int
    {
        for ($i = $at + 1; $i < strlen($source); $i++) {
            if ($source[$i] === '\\') {
                $i++;
            } elseif ($source[$i] === '`') {
                return $i;
            } elseif ($source[$i] === '$' && ($source[$i + 1] ?? '') === '{') {
                $end = self::closing($source, $i + 1);
                $i = $end ?? strlen($source);
            }
        }

        return strlen($source);
    }

    /** What a person reads: tags gone, `{expr}` shown as `expr`, `{'text'}` as `text`. */
    private static function text(string $raw): string
    {
        $raw = preg_replace('/\{\s*([\'"`])(.*?)\1\s*\}/s', '$2', $raw);
        $raw = preg_replace('/\{\s*([^{}]*?)\s*\}/s', '$1', $raw);
        $raw = preg_replace('/<[^>]*>/', ' ', $raw);

        return trim(preg_replace('/\s+/', ' ', $raw));
    }
}
