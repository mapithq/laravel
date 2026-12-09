<?php

namespace AbdullahDheir\Mapit\Inertia\Scan;

/**
 * Finds the Inertia visits in a script (ADR 0026): `router.get(url)`, `Inertia.post(url)`,
 * `this.$inertia.put(url)` and `form.delete(url)` where `form` came from `useForm()`. Each call
 * gets the function it is in, so a template handler `@click="remove"` can be followed to it.
 * It reads tokens, not a syntax tree: a URL that is not a string, a template literal or a `+` of
 * those comes back as `dynamic` and is never guessed at.
 */
final class ScriptScanner
{
    private const VERBS = ['visit', 'get', 'post', 'put', 'patch', 'delete'];

    /** Where the options object is, by verb: `router.post(url, data, options)`, `router.delete(url, options)`. */
    private const OPTIONS_AT = ['visit' => 1, 'get' => 2, 'post' => 2, 'put' => 2, 'patch' => 2, 'delete' => 1];

    private const NOT_A_NAME = ['if', 'for', 'while', 'switch', 'catch', 'function', 'return', 'await', 'async', 'with'];

    /**
     * @return array{calls: list<ScriptCall>, functions: array<string, list<ScriptCall>>, forms: list<string>, bare: list<string>}
     */
    public static function scan(string $source, int $firstLine = 1): array
    {
        $tokens = JsLexer::tokens($source, $firstLine);
        $forms = self::forms($tokens);
        $bare = self::bareVerbs($tokens);
        $calls = self::calls($tokens, $source, $forms, $bare);

        $functions = [];
        foreach ($calls as $call) {
            if ($call->owner !== null) {
                $functions[$call->owner][] = $call;
            }
        }

        return ['calls' => $calls, 'functions' => $functions, 'forms' => $forms, 'bare' => $bare];
    }

    /**
     * The visits in a template expression (`$inertia.post('/orders')`) and the function it
     * hands off to (`remove`, `remove(order)`), when it is nothing but that.
     *
     * @param  list<string>  $forms
     * @param  list<string>  $bare  verbs taken out of `useForm()`: `const { post } = useForm()`
     * @return array{calls: list<ScriptCall>, handler: string|null}
     */
    public static function expression(string $source, int $line, array $forms = [], array $bare = []): array
    {
        $tokens = JsLexer::tokens($source, $line);
        $handler = null;
        if (($tokens[0][0] ?? null) === JsLexer::ID && (count($tokens) === 1 || ($tokens[1][1] === '(' && ! in_array($tokens[0][1], ['router', 'Inertia'], true)))) {
            $handler = $tokens[0][1];
        }

        return ['calls' => self::calls($tokens, $source, $forms, $bare), 'handler' => $handler];
    }

    /**
     * The source of one URL expression as the template or script wrote it, for the label of
     * an element whose target cannot be read.
     *
     * @return array{0: string, 1: string} `[kind, url]`
     */
    public static function url(string $expression, int $line = 1): array
    {
        $tokens = JsLexer::tokens($expression, $line);

        return self::classify($tokens, $expression);
    }

    /** @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens @return list<string> */
    private static function forms(array $tokens): array
    {
        $forms = [];
        foreach ($tokens as $i => $token) {
            if ($token[0] === JsLexer::ID && $token[1] === 'useForm' && ($tokens[$i + 1][1] ?? '') === '('
                && ($tokens[$i - 1][1] ?? '') === '=' && ($tokens[$i - 2][0] ?? '') === JsLexer::ID) {
                $forms[] = $tokens[$i - 2][1];
            }
        }

        return array_values(array_unique($forms));
    }

    /**
     * The verbs `const { data, post, put } = useForm(...)` takes out, which are then called bare.
     *
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens
     * @return list<string>
     */
    private static function bareVerbs(array $tokens): array
    {
        $verbs = [];
        foreach ($tokens as $i => $token) {
            if ($token[0] !== JsLexer::ID || $token[1] !== 'useForm' || ($tokens[$i + 1][1] ?? '') !== '(' || ($tokens[$i - 1][1] ?? '') !== '=' || ($tokens[$i - 2][1] ?? '') !== '}') {
                continue;
            }
            for ($j = $i - 3; $j >= 0 && $tokens[$j][1] !== '{'; $j--) {
                if ($tokens[$j][0] === JsLexer::ID && in_array($tokens[$j][1], self::VERBS, true) && $tokens[$j][1] !== 'visit') {
                    $verbs[] = $tokens[$j][1];
                }
            }
        }

        return array_values(array_unique($verbs));
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens
     * @param  list<string>  $forms
     * @param  list<string>  $bare
     * @return list<ScriptCall>
     */
    private static function calls(array $tokens, string $source, array $forms, array $bare = []): array
    {
        $calls = [];
        /** @var list<string|null> $frames the name of each open `{` */
        $frames = [];
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            [$type, $value] = $tokens[$i];
            if ($type === JsLexer::P && $value === '{') {
                $frames[] = self::functionName($tokens, $i);

                continue;
            }
            if ($type === JsLexer::P && $value === '}') {
                array_pop($frames);

                continue;
            }
            if ($type !== JsLexer::ID) {
                continue;
            }

            $at = self::receiver($tokens, $i, $forms, $bare);
            if ($at === null) {
                continue;
            }
            [$verbAt, $isForm] = $at;
            $verb = $tokens[$verbAt][1];
            $open = $verbAt + 1;
            $args = self::arguments($tokens, $open);
            if ($args === [] || $args[0] === []) {
                continue;
            }

            $options = $args[$isForm ? 1 : self::OPTIONS_AT[$verb]] ?? [];
            $method = $verb === 'visit' ? (self::optionString($options, 'method') ?? 'get') : $verb;
            [$kind, $url] = self::classify($args[0], $source);

            $owner = null;
            foreach (array_reverse($frames) as $name) {
                if ($name !== null) {
                    $owner = $name;
                    break;
                }
            }
            // `const go = () => router.visit('/x')` has no braces to name it.
            $owner ??= ($tokens[$i - 1][1] ?? '') === '=>' ? self::arrowName($tokens, $i - 1) : null;

            $calls[] = new ScriptCall(strtoupper($method), $kind, $url, self::optionList($options, 'only'), $tokens[$i][2], $owner);
            $i = $open;
        }

        return $calls;
    }

    /**
     * The token index of the verb when `$i` starts `router.get(`, `Inertia.get(`, `$inertia.get(`
     * or `form.get(`, and whether the receiver is a form.
     *
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens
     * @param  list<string>  $forms
     * @param  list<string>  $bare
     * @return array{0: int, 1: bool}|null
     */
    private static function receiver(array $tokens, int $i, array $forms, array $bare): ?array
    {
        $name = $tokens[$i][1];
        if (in_array($name, $bare, true) && ($tokens[$i + 1][1] ?? '') === '(' && ($tokens[$i - 1][1] ?? '') !== '.' && ! in_array($tokens[$i - 1][1] ?? '', ['function'], true)) {
            return [$i, true];
        }
        $verb = $tokens[$i + 2] ?? null;
        $isVerb = ($tokens[$i + 1][1] ?? '') === '.' && $verb !== null && $verb[0] === JsLexer::ID
            && in_array($verb[1], self::VERBS, true) && ($tokens[$i + 3][1] ?? '') === '(';
        if (! $isVerb) {
            return null;
        }
        $previous = $tokens[$i - 1][1] ?? '';

        return match (true) {
            $name === '$inertia' => [$i + 2, false],
            in_array($name, ['router', 'Inertia'], true) && $previous !== '.' => [$i + 2, false],
            in_array(ltrim($name, '$'), $forms, true) && ($previous !== '.' || ($tokens[$i - 2][1] ?? '') === 'this') => [$i + 2, true],
            default => null,
        };
    }

    /**
     * The argument token lists of the call whose `(` is at `$open`.
     *
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens
     * @return list<list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>>
     */
    private static function arguments(array $tokens, int $open): array
    {
        $args = [[]];
        $depth = 0;
        for ($i = $open; $i < count($tokens); $i++) {
            $token = $tokens[$i];
            if ($token[0] === JsLexer::P && in_array($token[1], ['(', '[', '{'], true)) {
                if (++$depth > 1) {
                    $args[count($args) - 1][] = $token;
                }

                continue;
            }
            if ($token[0] === JsLexer::P && in_array($token[1], [')', ']', '}'], true)) {
                if (--$depth === 0) {
                    return $args;
                }
                $args[count($args) - 1][] = $token;

                continue;
            }
            if ($depth === 1 && $token[0] === JsLexer::P && $token[1] === ',') {
                $args[] = [];

                continue;
            }
            $args[count($args) - 1][] = $token;
        }

        return $args;
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens
     * @return array{0: string, 1: string}
     */
    private static function classify(array $tokens, string $source): array
    {
        if ($tokens === []) {
            return [ScriptCall::DYNAMIC, ''];
        }
        // Split on a top-level `+`.
        $pieces = [[]];
        $depth = 0;
        foreach ($tokens as $token) {
            if ($token[0] === JsLexer::P && in_array($token[1], ['(', '[', '{'], true)) {
                $depth++;
            } elseif ($token[0] === JsLexer::P && in_array($token[1], [')', ']', '}'], true)) {
                $depth--;
            }
            if ($depth === 0 && $token[0] === JsLexer::P && $token[1] === '+') {
                $pieces[] = [];

                continue;
            }
            $pieces[count($pieces) - 1][] = $token;
        }

        $url = '';
        $holes = false;
        $text = false;
        foreach ($pieces as $piece) {
            if (count($piece) === 1 && $piece[0][0] === JsLexer::STR) {
                $url .= $piece[0][1];
                $text = true;
            } elseif (count($piece) === 1 && $piece[0][0] === JsLexer::TPL) {
                $url .= $piece[0][1];
                $holes = $holes || $piece[0][5];
                $text = true;
            } else {
                $url .= '{}';
                $holes = true;
            }
        }
        if ($text) {
            return [$holes ? ScriptCall::PATTERN : ScriptCall::LITERAL, $url];
        }

        $expression = substr($source, $tokens[0][3], $tokens[count($tokens) - 1][4] - $tokens[0][3]);

        return [ScriptCall::DYNAMIC, trim(preg_replace('/\s+/', ' ', $expression))];
    }

    /** @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $options */
    private static function optionString(array $options, string $key): ?string
    {
        foreach ($options as $i => $token) {
            if ($token[0] === JsLexer::ID && $token[1] === $key && ($options[$i + 1][1] ?? '') === ':' && ($options[$i + 2][0] ?? '') === JsLexer::STR) {
                return $options[$i + 2][1];
            }
        }

        return null;
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $options
     * @return list<string>
     */
    private static function optionList(array $options, string $key): array
    {
        foreach ($options as $i => $token) {
            if ($token[0] === JsLexer::ID && $token[1] === $key && ($options[$i + 1][1] ?? '') === ':' && ($options[$i + 2][1] ?? '') === '[') {
                $list = [];
                for ($j = $i + 3; $j < count($options) && $options[$j][1] !== ']'; $j++) {
                    if ($options[$j][0] === JsLexer::STR) {
                        $list[] = $options[$j][1];
                    }
                }

                return $list;
            }
        }

        return [];
    }

    /**
     * The name of the function whose body opens at the `{` at `$brace`: `save() {`,
     * `function save() {`, `const save = () => {`, `save: function () {`.
     *
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens
     */
    private static function functionName(array $tokens, int $brace): ?string
    {
        $previous = $tokens[$brace - 1] ?? null;
        if ($previous === null) {
            return null;
        }
        if ($previous[1] === '=>') {
            return self::arrowName($tokens, $brace - 1);
        }
        if ($previous[1] !== ')') {
            return null;
        }
        $open = self::opening($tokens, $brace - 1);
        $before = $tokens[$open - 1] ?? null;
        if ($before === null) {
            return null;
        }
        if ($before[0] === JsLexer::ID && $before[1] === 'function') {
            return self::assignedName($tokens, $open - 1);
        }

        return $before[0] === JsLexer::ID && ! in_array($before[1], self::NOT_A_NAME, true) ? $before[1] : null;
    }

    /** The name an arrow function at the `=>` at `$arrow` is assigned to. @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens */
    private static function arrowName(array $tokens, int $arrow): ?string
    {
        $before = $tokens[$arrow - 1] ?? null;
        if ($before === null) {
            return null;
        }
        $start = $before[1] === ')' ? self::opening($tokens, $arrow - 1) : $arrow - 1;
        if ($before[1] === ')' && ($tokens[$start - 1][1] ?? '') === 'async') {
            $start--;
        }

        return self::assignedName($tokens, $start);
    }

    /** `name = <at>` or `name: <at>`. @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens */
    private static function assignedName(array $tokens, int $at): ?string
    {
        $sign = $tokens[$at - 1] ?? null;
        $name = $tokens[$at - 2] ?? null;

        return $sign !== null && in_array($sign[1], ['=', ':'], true) && $name !== null && $name[0] === JsLexer::ID ? $name[1] : null;
    }

    /** The index of the `(` that closes at `$close`. @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens */
    private static function opening(array $tokens, int $close): int
    {
        $depth = 0;
        for ($i = $close; $i >= 0; $i--) {
            if ($tokens[$i][0] !== JsLexer::P) {
                continue;
            }
            if ($tokens[$i][1] === ')') {
                $depth++;
            } elseif ($tokens[$i][1] === '(' && --$depth === 0) {
                return $i;
            }
        }

        return 0;
    }
}
