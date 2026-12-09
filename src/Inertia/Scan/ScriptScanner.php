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
     * @return array{calls: list<ScriptCall>, functions: array<string, list<ScriptCall>>, forms: list<string>, bare: list<string>, imports: array<string, array{imported: string, spec: string, line: int}>}
     */
    public static function scan(string $source, int $firstLine = 1): array
    {
        $tokens = JsLexer::tokens($source, $firstLine);
        $forms = self::forms($tokens);
        $bare = self::bareVerbs($tokens);
        $imports = self::imports($tokens);
        $calls = self::calls($tokens, $source, $forms, $bare, $imports);

        $functions = [];
        foreach ($calls as $call) {
            if ($call->owner !== null) {
                $functions[$call->owner][] = $call;
            }
        }

        return ['calls' => $calls, 'functions' => $functions, 'forms' => $forms, 'bare' => $bare, 'imports' => $imports];
    }

    /**
     * The visits in a template expression (`$inertia.post('/orders')`) and the function it
     * hands off to (`remove`, `remove(order)`), when it is nothing but that.
     *
     * @param  list<string>  $forms
     * @param  list<string>  $bare  verbs taken out of `useForm()`: `const { post } = useForm()`
     * @param  array<string, array{imported: string, spec: string, line: int}>  $imports
     * @return array{calls: list<ScriptCall>, handler: string|null}
     */
    public static function expression(string $source, int $line, array $forms = [], array $bare = [], array $imports = []): array
    {
        $tokens = JsLexer::tokens($source, $line);
        $handler = null;
        if (($tokens[0][0] ?? null) === JsLexer::ID && (count($tokens) === 1 || ($tokens[1][1] === '(' && ! in_array($tokens[0][1], ['router', 'Inertia'], true)))) {
            $handler = $tokens[0][1];
        }

        return ['calls' => self::calls($tokens, $source, $forms, $bare, $imports), 'handler' => $handler];
    }

    /**
     * The source of one URL expression as the template or script wrote it, for the label of
     * an element whose target cannot be read.
     *
     * @param  array<string, array{imported: string, spec: string, line: int}>  $imports
     * @return array{0: string, 1: string, 2?: string} `[kind, url]`, and `form` / a verb when the target said so
     */
    public static function url(string $expression, int $line = 1, array $imports = []): array
    {
        $tokens = JsLexer::tokens($expression, $line);

        return self::classify($tokens, $expression, $imports);
    }

    /**
     * What the file imports: `import X from 'a'`, `import { A, B as C } from 'b'`, `import * as N from 'c'`.
     *
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens
     * @return array<string, array{imported: string, spec: string, line: int}> by local name
     */
    public static function imports(array $tokens): array
    {
        $imports = [];
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            if ($tokens[$i][0] !== JsLexer::ID || $tokens[$i][1] !== 'import' || ($tokens[$i + 1][1] ?? '') === '(' || ($tokens[$i + 1][1] ?? '') === '.') {
                continue;
            }
            $names = [];
            $j = $i + 1;
            if (($tokens[$j][1] ?? '') === 'type') {
                $j++;
            }
            for (; $j < $count && ! ($tokens[$j][0] === JsLexer::ID && $tokens[$j][1] === 'from'); $j++) {
                $token = $tokens[$j];
                if ($token[0] === JsLexer::STR) { // `import 'side-effect'`
                    break;
                }
                if ($token[0] === JsLexer::P && $token[1] === '*') { // `* as ns`
                    if (($tokens[$j + 2][0] ?? '') === JsLexer::ID) {
                        $names[] = [$tokens[$j + 2][1], '*'];
                    }
                    $j += 2;

                    continue;
                }
                if ($token[0] !== JsLexer::ID || in_array($token[1], ['type', 'as'], true)) {
                    continue;
                }
                if (($tokens[$j - 1][1] ?? '') === 'as') { // `A as B`: B is the local name
                    if ($names !== []) {
                        $names[count($names) - 1][0] = $token[1];
                    }

                    continue;
                }
                $names[] = [$token[1], self::insideBraces($tokens, $j, $i) ? $token[1] : 'default'];
            }
            $spec = $tokens[$j + 1] ?? null;
            if (($tokens[$j][1] ?? '') === 'from' && $spec !== null && $spec[0] === JsLexer::STR) {
                foreach ($names as [$local, $imported]) {
                    $imports[$local] = ['imported' => $imported, 'spec' => $spec[1], 'line' => $tokens[$i][2]];
                }
            }
        }

        return $imports;
    }

    /**
     * The layout a script names: `defineOptions({ layout: X })`, `layout: [X, Y]`, `Page.layout = X`,
     * `export const layout = X`.
     *
     * @return list<array{local: string|null, spec: string|null, line: int}>
     */
    public static function layouts(string $source, int $firstLine = 1): array
    {
        $tokens = JsLexer::tokens($source, $firstLine);
        $found = [];
        foreach ($tokens as $i => $token) {
            if ($token[0] !== JsLexer::ID || $token[1] !== 'layout') {
                continue;
            }
            $next = $tokens[$i + 1][1] ?? '';
            $previous = $tokens[$i - 1][1] ?? '';
            if ($next === ':' || ($next === '=' && in_array($previous, ['.', 'const', 'let', 'var'], true))) {
                $after = $tokens[$i + 2] ?? null;
                if ($after !== null && $after[0] === JsLexer::ID) {
                    $found[] = ['local' => $after[1], 'spec' => null, 'line' => $token[2]];
                } elseif ($after !== null && $after[1] === '[') {
                    for ($j = $i + 3; $j < count($tokens) && $tokens[$j][1] !== ']'; $j++) {
                        if ($tokens[$j][0] === JsLexer::ID) {
                            $found[] = ['local' => $tokens[$j][1], 'spec' => null, 'line' => $token[2]];
                        }
                    }
                }
            }
        }

        return $found;
    }

    /** @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens */
    private static function insideBraces(array $tokens, int $at, int $from): bool
    {
        for ($k = $at - 1; $k > $from; $k--) {
            if ($tokens[$k][1] === '{') {
                return true;
            }
            if ($tokens[$k][1] === '}') {
                return false;
            }
        }

        return false;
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
     * @param  array<string, array{imported: string, spec: string, line: int}>  $imports
     * @return list<ScriptCall>
     */
    private static function calls(array $tokens, string $source, array $forms, array $bare = [], array $imports = []): array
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
            [$kind, $url] = self::classify($args[0], $source, $imports);
            $explicit = $verb !== 'visit' || self::optionString($options, 'method') !== null;

            $owner = null;
            foreach (array_reverse($frames) as $name) {
                if ($name !== null) {
                    $owner = $name;
                    break;
                }
            }
            // `const go = () => router.visit('/x')` has no braces to name it.
            $owner ??= ($tokens[$i - 1][1] ?? '') === '=>' ? self::arrowName($tokens, $i - 1) : null;

            $calls[] = new ScriptCall(strtoupper($method), $kind, $url, self::optionList($options, 'only'), $tokens[$i][2], $owner, $explicit);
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
     * @param  array<string, array{imported: string, spec: string, line: int}>  $imports
     * @return array{0: string, 1: string, 2?: string}
     */
    private static function classify(array $tokens, string $source, array $imports = []): array
    {
        if ($tokens === []) {
            return [ScriptCall::DYNAMIC, ''];
        }
        $named = self::named($tokens, $imports);
        if ($named !== null) {
            return $named;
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

    /** Wayfinder's verbs and helpers on a generated function: `store.url()`, `store.post()`, `store.form()`. */
    private const GENERATED = ['url', 'get', 'post', 'put', 'patch', 'delete', 'head', 'form'];

    /**
     * A target that names a route: Ziggy's `route('x', ...)`, a Wayfinder named-route function
     * (`edit.url()` imported from `@/routes/account`) or a Wayfinder action (`store.url()` imported
     * from `@/actions/App/Http/Controllers/OrderController`). The whole expression has to be that
     * one call, or it is not read.
     *
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens
     * @param  array<string, array{imported: string, spec: string, line: int}>  $imports
     * @return array{0: string, 1: string, 2?: string}|null
     */
    private static function named(array $tokens, array $imports): ?array
    {
        $i = 0;
        if (($tokens[0][1] ?? '') === 'this' && ($tokens[1][1] ?? '') === '.') {
            $i = 2;
        }
        if (($tokens[$i][0] ?? '') !== JsLexer::ID) {
            return null;
        }
        $local = $tokens[$i][1];

        // Ziggy
        if ($local === 'route' && ($tokens[$i + 1][1] ?? '') === '(' && ($tokens[$i + 2][0] ?? '') === JsLexer::STR && self::spans($tokens, $i + 1, true)) {
            return [ScriptCall::ROUTE, $tokens[$i + 2][1]];
        }

        if (! isset($imports[$local])) {
            return null;
        }
        $members = [];
        $j = $i + 1;
        while (($tokens[$j][1] ?? '') === '.' && ($tokens[$j + 1][0] ?? '') === JsLexer::ID) {
            $members[] = $tokens[$j + 1][1];
            $j += 2;
        }
        if (($tokens[$j][1] ?? '') !== '(' || ! self::spans($tokens, $j)) {
            return null;
        }
        $hint = in_array('form', $members, true) ? 'form' : null;
        foreach ($members as $member) {
            if (in_array($member, ['get', 'post', 'put', 'patch', 'delete', 'head'], true)) {
                $hint = strtoupper($member);
            }
        }
        $plain = array_values(array_filter($members, static fn (string $m): bool => ! in_array($m, self::GENERATED, true)));
        $import = $imports[$local];

        if (preg_match('#(?:^|/)actions/((?:[\w.-]+/)*[\w.-]+)$#', $import['spec'], $m)) {
            $class = str_replace('/', '\\', $m[1]);
            $method = $import['imported'] === 'default' || $import['imported'] === '*' ? ($plain[0] ?? '__invoke') : $import['imported'];

            return [ScriptCall::ACTION, "{$class}@{$method}"] + ($hint === null ? [] : [2 => $hint]);
        }
        if (preg_match('#(?:^|/)routes(?:/((?:[\w.-]+/)*[\w.-]+))?$#', $import['spec'], $m)) {
            $prefix = isset($m[1]) ? str_replace('/', '.', $m[1]).'.' : '';
            $name = $import['imported'] === 'default' || $import['imported'] === '*' ? ($plain[0] ?? null) : $import['imported'];

            return $name === null ? null : [ScriptCall::ROUTE, $prefix.$name] + ($hint === null ? [] : [2 => $hint]);
        }

        return null;
    }

    /**
     * Whether the `(` at `$open` closes at the last token. With `$query`, a tail that only adds to
     * the URL (`+ '?page=' + n`, `.toString()`) is allowed: the path is still the route's.
     *
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int, 5: bool}>  $tokens
     */
    private static function spans(array $tokens, int $open, bool $query = false): bool
    {
        $depth = 0;
        $last = count($tokens) - 1;
        for ($k = $open; $k <= $last; $k++) {
            if ($tokens[$k][0] === JsLexer::P && $tokens[$k][1] === '(') {
                $depth++;
            } elseif ($tokens[$k][0] === JsLexer::P && $tokens[$k][1] === ')' && --$depth === 0) {
                if ($k === $last) {
                    return true;
                }

                return $query && (($tokens[$k + 1][1] ?? '') === '+' || (($tokens[$k + 1][1] ?? '') === '.' && ($tokens[$k + 2][1] ?? '') === 'toString' && $k + 4 === $last));
            }
        }

        return false;
    }
}
