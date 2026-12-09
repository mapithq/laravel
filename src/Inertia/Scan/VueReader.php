<?php

namespace AbdullahDheir\Mapit\Inertia\Scan;

/**
 * The links, forms and buttons of a Vue single-file component that Inertia follows (ADR 0026),
 * for Vue 3 and the Vue 2 spellings: `<Link>` / `<inertia-link>`, v2's `<Form>`, a `<form>`
 * or `<button>` whose handler calls `router` / `$inertia` / a `useForm` form, inline or in a
 * function of the script. Read from text, no Node needed.
 */
final class VueReader
{
    private const LINKS = ['link', 'inertia-link', 'inertialink'];

    /** @return list<ClientElement> */
    public static function read(string $source): array
    {
        $forms = [];
        $functions = [];
        preg_match_all('#<script\b[^>]*>(.*?)</script>#s', $source, $scripts, PREG_OFFSET_CAPTURE);
        foreach ($scripts[1] as [$code, $offset]) {
            $scan = ScriptScanner::scan($code, self::lineAt($source, $offset));
            $forms = [...$forms, ...$scan['forms']];
            foreach ($scan['functions'] as $name => $calls) {
                $functions[$name] = [...($functions[$name] ?? []), ...$calls];
            }
        }

        if (! preg_match('#^<template\b[^>]*>#m', $source, $open, PREG_OFFSET_CAPTURE)) {
            return [];
        }
        $start = $open[0][1] + strlen($open[0][0]);
        $end = strrpos($source, '</template>');
        $html = substr($source, $start, ($end === false || $end < $start ? strlen($source) : $end) - $start);
        $elements = MarkupScanner::elements($html, self::lineAt($source, $start));

        $found = [];
        foreach ($elements as $element) {
            array_push($found, ...self::element($element, $elements, $forms, $functions));
        }

        return $found;
    }

    /**
     * @param  array{name: string, attrs: array<string, string|true>, line: int, parent: int|null, text: string, index: int}  $element
     * @param  list<array{name: string, attrs: array<string, string|true>, line: int, parent: int|null, text: string, index: int}>  $all
     * @param  list<string>  $forms
     * @param  array<string, list<ScriptCall>>  $functions
     * @return list<ClientElement>
     */
    private static function element(array $element, array $all, array $forms, array $functions): array
    {
        $name = strtolower($element['name']);
        $conditions = self::conditions($element, $all);

        if (in_array($name, self::LINKS, true)) {
            return self::link($element, $conditions);
        }
        if ($name === 'form' && $element['name'] === 'Form') {
            $name = 'inertiaform';
        }
        if ($name === 'inertiaform') {
            $action = self::attribute($element, 'action');
            if ($action === null) {
                return [];
            }
            $method = strtoupper(self::attribute($element, 'method')[1] ?? 'get');

            return self::emit('form', $method, $action, self::formLabel($element, $all), $element['line'], [], [], $conditions);
        }

        $handlerName = match ($name) {
            'form' => 'submit',
            'button' => 'click',
            default => null,
        };
        if ($handlerName === null) {
            return [];
        }
        $expression = self::handler($element, $handlerName);
        if ($expression === null) {
            return [];
        }

        $scan = ScriptScanner::expression($expression, $element['line'], $forms);
        $calls = $scan['calls'];
        $extra = [];
        if ($calls === [] && $scan['handler'] !== null) {
            $calls = $functions[$scan['handler']] ?? [];
            $extra = array_map(static fn (ScriptCall $call): int => $call->line, $calls);
        }
        $kind = $name === 'form' ? 'form' : 'button';
        $label = $kind === 'form' ? self::formLabel($element, $all) : self::text($element['text']);

        $found = [];
        foreach ($calls as $call) {
            array_push($found, ...self::emit($kind, $call->method, [$call->urlKind, $call->url], $label, $element['line'], $extra === [] ? [$call->line] : [$call->line], $call->only, $conditions));
        }

        return $found;
    }

    /**
     * @param  array{name: string, attrs: array<string, string|true>, line: int, parent: int|null, text: string, index: int}  $element
     * @param  list<array{expr: string, line: int}>  $conditions
     * @return list<ClientElement>
     */
    private static function link(array $element, array $conditions): array
    {
        $href = self::attribute($element, 'href');
        if ($href === null) {
            return [];
        }
        $method = strtoupper(self::attribute($element, 'method')[1] ?? 'get');
        $as = self::attribute($element, 'as')[1] ?? 'a';
        $only = [];
        $onlyAttr = self::attribute($element, 'only');
        if ($onlyAttr !== null && $onlyAttr[0] === ScriptCall::DYNAMIC) {
            preg_match_all('/[\'"]([^\'"]+)[\'"]/', $onlyAttr[1], $keys);
            $only = $keys[1];
        }

        return self::emit(strtolower((string) $as) === 'button' ? 'button' : 'link', $method, $href, self::text($element['text']), $element['line'], [], $only, $conditions);
    }

    /**
     * @param  array{0: string, 1: string}  $target  `[kind, url]`
     * @param  list<int>  $lines
     * @param  list<string>  $only
     * @param  list<array{expr: string, line: int}>  $conditions
     * @return list<ClientElement>
     */
    private static function emit(string $kind, string $method, array $target, string $label, int $line, array $lines, array $only, array $conditions): array
    {
        [$targetKind, $url] = $target;
        if ($targetKind !== ScriptCall::DYNAMIC && preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|#)~i', $url)) {
            return []; // another site, a mail link or an anchor
        }
        if ($targetKind === ScriptCall::DYNAMIC) {
            $url = '{'.$url.'}';
        }

        return [new ClientElement($kind, $method, $targetKind, $url, $label === '' ? "{$kind} {$url}" : $label, $line, $lines, $only, $conditions)];
    }

    /**
     * A static attribute is a literal; `:name="expr"` is an expression.
     *
     * @param  array{name: string, attrs: array<string, string|true>, line: int, parent: int|null, text: string, index: int}  $element
     * @return array{0: string, 1: string}|null `[kind, value]`, `kind` being what ScriptScanner::url says
     */
    private static function attribute(array $element, string $name): ?array
    {
        foreach ($element['attrs'] as $key => $value) {
            if (! is_string($value)) {
                continue;
            }
            if ($key === $name) {
                return [ScriptCall::LITERAL, trim($value)];
            }
            if ($key === ":{$name}" || $key === "v-bind:{$name}") {
                return ScriptScanner::url($value, $element['line']);
            }
        }

        return null;
    }

    /** The expression of `@click` / `@click.prevent` / `v-on:click`. */
    private static function handler(array $element, string $event): ?string
    {
        foreach ($element['attrs'] as $key => $value) {
            if (is_string($value) && preg_match('/^(?:@|v-on:)'.$event.'(?:\.[\w.]+)?$/', $key)) {
                return $value;
            }
        }

        return null;
    }

    /**
     * The `v-if` / `v-else-if` / `v-show` of the element and its ancestors, outermost first.
     *
     * @param  list<array{name: string, attrs: array<string, string|true>, line: int, parent: int|null, text: string, index: int}>  $all
     * @return list<array{expr: string, line: int}>
     */
    private static function conditions(array $element, array $all): array
    {
        $conditions = [];
        for ($current = $element; $current !== null; $current = $current['parent'] === null ? null : $all[$current['parent']]) {
            foreach (['v-if', 'v-else-if', 'v-show'] as $directive) {
                if (is_string($current['attrs'][$directive] ?? null)) {
                    array_unshift($conditions, ['expr' => trim(preg_replace('/\s+/', ' ', $current['attrs'][$directive])), 'line' => $current['line']]);
                }
            }
        }

        return $conditions;
    }

    /** What a person sees on a form: the text of its submit button. */
    private static function formLabel(array $form, array $all): string
    {
        foreach ($all as $element) {
            for ($parent = $element['parent']; $parent !== null; $parent = $all[$parent]['parent']) {
                if ($parent === $form['index'] && strtolower($element['name']) === 'button') {
                    $label = self::text($element['text']);
                    if ($label !== '') {
                        return $label;
                    }
                }
            }
        }

        return '';
    }

    /** Text with its tags gone and `{{ expr }}` shown as `expr`. */
    private static function text(string $text): string
    {
        $text = preg_replace('/\{\{\s*(.*?)\s*\}\}/s', '$1', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    private static function lineAt(string $source, int $offset): int
    {
        return substr_count($source, "\n", 0, $offset) + 1;
    }
}
