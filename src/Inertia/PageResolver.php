<?php

namespace AbdullahDheir\Mapit\Inertia;

use AbdullahDheir\Mapit\Support\ProjectFiles;

/**
 * Which file an Inertia page name (`Orders/Index`) loads. The answer comes from the app's own
 * page resolver in `resources/js/app.*` or `ssr.*`: every `` `./pages/${name}.vue` `` (or
 * `'./pages/' + name + '.vue'`) in it is a pattern to try, with aliases (`@/pages/...`)
 * resolved by `AliasMap`. When no pattern finds a file, Laravel's default `resources/js/Pages/`
 * is tried, and the answer says it was a convention.
 *
 * Paths are matched against the real file list, so `Pages` and `pages` stay different on
 * every operating system.
 */
final class PageResolver
{
    public const EXTENSIONS = ['vue', 'tsx', 'jsx', 'svelte', 'js', 'ts'];

    private const ENTRIES = ['app', 'ssr'];

    private const ENTRY_EXTENSIONS = ['js', 'ts', 'jsx', 'tsx', 'mjs', 'mts'];

    private const CONVENTION = ['resources/js/Pages/', 'resources/js/pages/'];

    /** @var array<string, true> */
    private array $index;

    /** @var list<array{prefix: string, suffix: string}>|null */
    private ?array $patterns = null;

    public function __construct(private readonly ProjectFiles $files, private readonly AliasMap $aliases)
    {
        $this->index = array_fill_keys($files->frontend(), true);
    }

    /** @return array{file: string, via: 'resolver'|'convention'}|null */
    public function resolve(string $component): ?array
    {
        foreach ($this->patterns() as $pattern) {
            foreach ($this->candidates($pattern['prefix'], $component, $pattern['suffix']) as $file) {
                if (isset($this->index[$file])) {
                    return ['file' => $file, 'via' => 'resolver'];
                }
            }
        }
        foreach (self::CONVENTION as $dir) {
            foreach ($this->candidates($dir, $component, '') as $file) {
                if (isset($this->index[$file])) {
                    return ['file' => $file, 'via' => 'convention'];
                }
            }
        }

        return null;
    }

    /** @return list<string> */
    private function candidates(string $prefix, string $component, string $suffix): array
    {
        $base = $prefix.$component;
        if (preg_match('/\.(?:'.implode('|', self::EXTENSIONS).')$/', $suffix)) {
            return [$base.$suffix];
        }

        // A suffix with no extension (`/Index`, or nothing): the bundler tries them all.
        return array_map(static fn (string $ext): string => "{$base}{$suffix}.{$ext}", self::EXTENSIONS);
    }

    /** @return list<array{prefix: string, suffix: string}> */
    private function patterns(): array
    {
        if ($this->patterns !== null) {
            return $this->patterns;
        }

        $patterns = [];
        foreach (self::ENTRIES as $entry) {
            foreach (self::ENTRY_EXTENSIONS as $ext) {
                $file = "resources/js/{$entry}.{$ext}";
                if (! isset($this->index[$file])) {
                    continue;
                }
                $source = $this->files->read($file);
                $found = [];
                // `./pages/${name}.vue`
                preg_match_all('/`([^`$]*)\$\{\s*[\w.]+\s*\}([^`$]*)`/', $source, $templates, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
                foreach ($templates as $m) {
                    $found[$m[0][1]] = [$m[1][0], $m[2][0]];
                }
                // './pages/' + name + '.vue'
                preg_match_all('/([\'"])([^\'"]*)\1\s*\+\s*[\w.]+\s*(?:\+\s*([\'"])([^\'"]*)\3)?/', $source, $joins, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
                foreach ($joins as $m) {
                    $found[$m[0][1]] = [$m[2][0], $m[4][0] ?? ''];
                }
                ksort($found);

                foreach ($found as [$prefix, $suffix]) {
                    $dir = $this->aliases->resolve($prefix, $file);
                    if ($dir !== null && $dir !== '' && ! in_array(['prefix' => $dir, 'suffix' => $suffix], $patterns, true)) {
                        $patterns[] = ['prefix' => $dir, 'suffix' => $suffix];
                    }
                }
            }
        }

        return $this->patterns = $patterns;
    }
}
