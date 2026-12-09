<?php

namespace AbdullahDheir\Mapit\Inertia;

use AbdullahDheir\Mapit\Support\ProjectFiles;

/**
 * The import aliases of the front end (`@/` is `resources/js/`), read from
 * `vite.config.*` (`resolve.alias`) and `tsconfig.json` / `jsconfig.json`
 * (`compilerOptions.paths`). Nothing is run: the files are read as text.
 * `@` falls back to `resources/js` when neither file says otherwise.
 *
 * An alias whose target is not a plain path (a call this cannot read) is left out.
 */
final class AliasMap
{
    private const VITE = ['vite.config.js', 'vite.config.ts', 'vite.config.mjs', 'vite.config.mts'];

    private const TSCONFIG = ['tsconfig.json', 'jsconfig.json'];

    /** @param  array<string, string>  $aliases  prefix (`@`) => directory relative to the app root, no slashes at either end */
    public function __construct(private readonly array $aliases = ['@' => 'resources/js']) {}

    public static function for(ProjectFiles $files): self
    {
        $aliases = [];
        foreach (self::VITE as $name) {
            if (is_file($files->path($name))) {
                $aliases += self::fromVite($files->read($name));
            }
        }
        foreach (self::TSCONFIG as $name) {
            if (is_file($files->path($name))) {
                $aliases += self::fromTsconfig($files->read($name));
            }
        }

        return new self($aliases + ['@' => 'resources/js']);
    }

    /** @return array<string, string> */
    public function all(): array
    {
        return $this->aliases;
    }

    /**
     * A specifier as a path relative to the app root, or null for a package name.
     * `./x` and `../x` are taken from the importing file; a trailing `/` is kept.
     */
    public function resolve(string $specifier, string $fromFile): ?string
    {
        if (str_starts_with($specifier, './') || str_starts_with($specifier, '../')) {
            return self::normalize(dirname($fromFile).'/'.$specifier);
        }
        foreach ($this->aliases as $alias => $dir) {
            if ($specifier === $alias || str_starts_with($specifier, $alias.'/')) {
                return self::normalize($dir.substr($specifier, strlen($alias)));
            }
        }

        return null;
    }

    /** @return array<string, string> */
    public static function fromVite(string $source): array
    {
        $aliases = [];

        // alias: { '@': '/resources/js', '~': path.resolve(__dirname, 'resources/js') }
        if (preg_match('/\balias\s*:\s*\{(.*?)\}\s*,?\s*(?:\}|\)|$|\w+\s*:)/s', $source, $block)) {
            foreach (self::split($block[1]) as $entry) {
                if (preg_match('/^\s*[\'"]?([^\'":\s]+)[\'"]?\s*:\s*(.+)$/s', $entry, $m) && ($dir = self::directory($m[2])) !== null) {
                    $aliases[$m[1]] = $dir;
                }
            }
        }

        // alias: [{ find: '@', replacement: '/resources/js' }]
        if (preg_match_all('/find\s*:\s*[\'"]([^\'"]+)[\'"]\s*,\s*replacement\s*:\s*([^}]+)\}/s', $source, $all, PREG_SET_ORDER)) {
            foreach ($all as $m) {
                if (($dir = self::directory($m[2])) !== null) {
                    $aliases += [$m[1] => $dir];
                }
            }
        }

        return $aliases;
    }

    /** @return array<string, string> */
    public static function fromTsconfig(string $source): array
    {
        $config = json_decode(self::jsonc($source), true);
        $options = is_array($config) ? ($config['compilerOptions'] ?? []) : [];
        $paths = is_array($options['paths'] ?? null) ? $options['paths'] : [];
        $base = is_string($options['baseUrl'] ?? null) ? $options['baseUrl'] : '.';

        $aliases = [];
        foreach ($paths as $pattern => $targets) {
            $target = is_array($targets) ? ($targets[0] ?? null) : null;
            if (! is_string($target) || ! str_ends_with((string) $pattern, '/*') || ! str_ends_with($target, '/*')) {
                continue; // only `@/*` => `./dir/*` is an alias for a whole directory
            }
            $dir = self::normalize($base.'/'.substr($target, 0, -2));
            if ($dir !== null) {
                $aliases[substr((string) $pattern, 0, -2)] = trim($dir, '/');
            }
        }

        return $aliases;
    }

    /** Comments and trailing commas removed, strings left alone. */
    private static function jsonc(string $source): string
    {
        $out = '';
        $length = strlen($source);
        for ($i = 0; $i < $length; $i++) {
            $char = $source[$i];
            if ($char === '"') {
                $end = $i + 1;
                while ($end < $length && ($source[$end] !== '"' || $source[$end - 1] === '\\')) {
                    $end++;
                }
                $out .= substr($source, $i, $end - $i + 1);
                $i = $end;
            } elseif ($char === '/' && ($source[$i + 1] ?? '') === '/') {
                $i = strpos($source, "\n", $i) ?: $length;
            } elseif ($char === '/' && ($source[$i + 1] ?? '') === '*') {
                $i = ($close = strpos($source, '*/', $i + 2)) === false ? $length : $close + 1;
            } else {
                $out .= $char;
            }
        }

        return (string) preg_replace('/,(\s*[}\]])/', '$1', $out);
    }

    /** Splits `a: 1, b: f(x, y)` at the commas outside brackets and strings. @return list<string> */
    private static function split(string $body): array
    {
        $parts = [];
        $depth = 0;
        $quote = null;
        $current = '';
        foreach (str_split($body) as $char) {
            if ($quote !== null) {
                $quote = $char === $quote ? null : $quote;
            } elseif ($char === '"' || $char === "'" || $char === '`') {
                $quote = $char;
            } elseif (in_array($char, ['(', '[', '{'], true)) {
                $depth++;
            } elseif (in_array($char, [')', ']', '}'], true)) {
                $depth--;
            } elseif ($char === ',' && $depth === 0) {
                $parts[] = $current;
                $current = '';

                continue;
            }
            $current .= $char;
        }
        $parts[] = $current;

        return array_values(array_filter($parts, static fn (string $part): bool => trim($part) !== ''));
    }

    /**
     * The directory a Vite alias value names, from the string literals in it: `'/resources/js'`,
     * `path.resolve(__dirname, 'resources/js')`, `fileURLToPath(new URL('./resources/js', import.meta.url))`.
     * Everything is taken relative to the app root.
     */
    private static function directory(string $value): ?string
    {
        if (! preg_match_all('/([\'"`])([^\'"`$]*)\1/', $value, $strings) || $strings[2] === []) {
            return null;
        }
        $path = self::normalize(implode('/', array_map(static fn (string $s): string => trim($s, '/'), $strings[2])));

        return $path === null || $path === '' ? null : trim($path, '/');
    }

    /** Dots and doubled slashes folded; null when it climbs out of the root. */
    private static function normalize(string $path): ?string
    {
        $trailing = str_ends_with($path, '/');
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $path)) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                if ($parts === []) {
                    return null;
                }
                array_pop($parts);

                continue;
            }
            $parts[] = $part;
        }

        return implode('/', $parts).($trailing && $parts !== [] ? '/' : '');
    }
}
