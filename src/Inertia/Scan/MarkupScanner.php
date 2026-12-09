<?php

namespace AbdullahDheir\Mapit\Inertia\Scan;

/**
 * Reads the elements of an HTML-like template: Vue's `<template>`, a Svelte file's markup. It
 * keeps what the readers need and nothing else: each element's name, attributes, the line of
 * its tag, its offset, its parent and the text inside it. An attribute value that opens with `{`
 * (Svelte: `href={url}`, `onclick={() => go('/x')}`) is read to its balanced `}` and kept with its braces.
 *
 * An element is `['name', 'attrs', 'line', 'parent', 'text', 'index']`; an attribute without a
 * value is `true`.
 */
final class MarkupScanner
{
    private const VOID = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'];

    /** @return list<array{name: string, attrs: array<string, string|true>, line: int, parent: int|null, text: string, index: int, start: int}> */
    public static function elements(string $html, int $firstLine = 1): array
    {
        $elements = [];
        /** @var list<int> $open indexes of the elements not yet closed */
        $open = [];
        $length = strlen($html);
        $line = $firstLine;
        $i = 0;

        while ($i < $length) {
            $lt = strpos($html, '<', $i);
            $text = substr($html, $i, ($lt === false ? $length : $lt) - $i);
            if ($text !== '') {
                foreach ($open as $index) {
                    $elements[$index]['text'] .= $text;
                }
                $line += substr_count($text, "\n");
            }
            if ($lt === false) {
                break;
            }
            $i = $lt;

            if (substr($html, $i, 4) === '<!--') {
                $end = strpos($html, '-->', $i);
                $end = $end === false ? $length : $end + 3;
                $line += substr_count($html, "\n", $i, $end - $i);
                $i = $end;

                continue;
            }
            if (preg_match('/\G<\/([A-Za-z][\w.:-]*)\s*>/', $html, $m, 0, $i)) {
                $name = strtolower($m[1]);
                for ($k = count($open) - 1; $k >= 0; $k--) {
                    if (strtolower($elements[$open[$k]]['name']) === $name) {
                        array_splice($open, $k);
                        break;
                    }
                }
                $i += strlen($m[0]);

                continue;
            }
            if (! preg_match('/\G<([A-Za-z][\w.:-]*)/', $html, $m, 0, $i)) {
                $i++; // a lone `<`

                continue;
            }

            $tagLine = $line;
            $name = $m[1];
            $i += strlen($m[0]);
            $attrs = [];
            $selfClosing = false;
            while ($i < $length) {
                if (! preg_match('/\G\s+/', $html, $space, 0, $i)) {
                    $space = [''];
                }
                $line += substr_count($space[0], "\n");
                $i += strlen($space[0]);
                if (substr($html, $i, 2) === '/>') {
                    $selfClosing = true;
                    $i += 2;
                    break;
                }
                if (($html[$i] ?? '') === '>') {
                    $i++;
                    break;
                }
                if (($html[$i] ?? '') === '{' && ($close = JsxScanner::closing($html, $i)) !== null) { // Svelte `{...props}`
                    $inner = trim(substr($html, $i + 1, $close - $i - 1));
                    if (str_starts_with($inner, '...')) {
                        $attrs['{...}'] = trim(substr($inner, 3));
                    }
                    $line += substr_count($html, "\n", $i, $close - $i);
                    $i = $close + 1;

                    continue;
                }
                if (! preg_match('/\G([^\s=>\/][^\s=>]*)/', $html, $attr, 0, $i)) {
                    $i++;

                    continue;
                }
                $i += strlen($attr[0]);
                $value = true;
                if (($html[$i] ?? '') === '=') {
                    $i++;
                    $quote = $html[$i] ?? '';
                    if ($quote === '{' && ($close = JsxScanner::closing($html, $i)) !== null) {
                        $value = substr($html, $i, $close - $i + 1);
                        $i = $close + 1;
                    } elseif ($quote === '"' || $quote === "'") {
                        $end = strpos($html, $quote, $i + 1);
                        $end = $end === false ? $length : $end;
                        $value = substr($html, $i + 1, $end - $i - 1);
                        $i = $end + 1;
                    } elseif (preg_match('/\G[^\s>]+/', $html, $bare, 0, $i)) {
                        $value = $bare[0];
                        $i += strlen($bare[0]);
                    }
                    if (is_string($value)) {
                        $line += substr_count($value, "\n");
                    }
                }
                $attrs[$attr[1]] = $value;
            }

            $index = count($elements);
            $elements[] = ['name' => $name, 'attrs' => $attrs, 'line' => $tagLine, 'parent' => $open === [] ? null : $open[count($open) - 1], 'text' => '', 'index' => $index, 'start' => $lt];
            if (! $selfClosing && ! in_array($name, self::VOID, true)) {
                $open[] = $index;
            }
        }

        return $elements;
    }
}
