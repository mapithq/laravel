<?php

namespace Mapit\Support;

use FilesystemIterator;
use InvalidArgumentException;
use PhpParser\Node\Stmt;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The files of the scanned app that extractors may read. Zero-config: the scan
 * roots and the ignore list are fixed. Paths are relative to the app root, use
 * `/`, and come back sorted bytewise so output stays deterministic.
 *
 * Symlinks are never followed: a scan stays inside the app and cannot loop.
 */
final class ProjectFiles
{
    /** Directory names skipped at any depth. */
    public const IGNORED = ['vendor', 'node_modules', 'storage', '.git'];

    /** Parsed files kept at once. An AST weighs far more than its source. */
    public const AST_CACHE = 64;

    /** @var array<string, list<string>> */
    private array $cache = [];

    /** @var array<string, list<Stmt>> least recently used first */
    private array $asts = [];

    private function __construct(private readonly string $root) {}

    public static function for(string $root): self
    {
        $real = realpath($root);
        if ($real === false || ! is_dir($real)) {
            throw new InvalidArgumentException("Not a directory: {$root}");
        }

        // Always `/`, so `path()` and the relative paths agree on Windows too.
        return new self(str_replace('\\', '/', $real));
    }

    public function root(): string
    {
        return $this->root;
    }

    /** Absolute path of a file given relative to the root. */
    public function path(string $relative): string
    {
        $relative = str_replace('\\', '/', $relative);
        if (str_starts_with($relative, '/') || in_array('..', explode('/', $relative), true)) {
            throw new InvalidArgumentException("Path must be relative and stay inside the project: {$relative}");
        }

        return $this->root.'/'.$relative;
    }

    public function read(string $relative): string
    {
        $contents = @file_get_contents($this->path($relative));
        if ($contents === false) {
            throw new InvalidArgumentException("Cannot read {$relative}");
        }

        return $contents;
    }

    /**
     * The AST of a PHP file, shared by every extractor of a scan. The cache is
     * bounded, so memory does not grow with the size of the app.
     *
     * @return list<Stmt>
     */
    public function stmts(string $relative): array
    {
        $stmts = $this->asts[$relative] ?? PhpParserFactory::parse($this->read($relative))->stmts;

        unset($this->asts[$relative]);
        $this->asts[$relative] = $stmts;
        if (count($this->asts) > self::AST_CACHE) {
            unset($this->asts[array_key_first($this->asts)]);
        }

        return $stmts;
    }

    /** @return list<string> routes/**.php */
    public function routes(): array
    {
        return $this->list('routes', '.php', blade: false);
    }

    /** @return list<string> app/**.php */
    public function app(): array
    {
        return $this->list('app', '.php', blade: false);
    }

    /** @return list<string> database/migrations/**.php */
    public function migrations(): array
    {
        return $this->list('database/migrations', '.php', blade: false);
    }

    /**
     * resources/views/**.blade.php and **.php: the first two extensions Laravel's view finder
     * tries (`.css` and `.html` views are not read). Use `viewNames()` to map names to files.
     *
     * @return list<string>
     */
    public function views(): array
    {
        return $this->list('resources/views', ['.blade.php', '.php'], blade: true);
    }

    /**
     * Dotted view name => file, with Laravel's precedence: `a/b.blade.php` wins over `a/b.php`.
     *
     * @return array<string, string>
     */
    public function viewNames(): array
    {
        $names = [];
        foreach ($this->views() as $file) {
            $name = str_replace('/', '.', substr($file, strlen('resources/views/'), -strlen(self::isPlainView($file) ? '.php' : '.blade.php')));
            if (! isset($names[$name]) || self::isPlainView($names[$name])) {
                $names[$name] = $file;
            }
        }

        return $names;
    }

    /** A `.php` view is plain PHP and HTML: Laravel does not compile it as Blade. */
    public static function isPlainView(string $file): bool
    {
        return ! str_ends_with($file, '.blade.php');
    }

    /**
     * resources/js/**: the scripts and components of an Inertia client. Not part of `all()`,
     * so only an app that has one pays for the walk.
     *
     * @return list<string>
     */
    public function frontend(): array
    {
        return $this->list('resources/js', ['.vue', '.jsx', '.tsx', '.svelte', '.js', '.ts', '.mjs', '.mts'], blade: false);
    }

    /**
     * The language files: `lang/` and `resources/lang/` (Laravel, `.json` and `.php`), and the
     * `.json` files of a client's locale folders under `resources/js` (`locales`, `lang`, `i18n`).
     *
     * @return list<string>
     */
    public function translations(): array
    {
        $client = array_filter(
            $this->list('resources/js', '.json', blade: false),
            static fn (string $file): bool => preg_match('#/(?:locales?|lang|i18n|translations)/#', $file) === 1,
        );
        $found = [...$this->list('lang', ['.json', '.php'], blade: false), ...$this->list('resources/lang', ['.json', '.php'], blade: false), ...$client];
        sort($found, SORT_STRING);

        return $found;
    }

    /** @return list<string> every file above, sorted */
    public function all(): array
    {
        $all = [...$this->routes(), ...$this->app(), ...$this->migrations(), ...$this->views()];
        usort($all, strcmp(...));

        return $all;
    }

    /** @return list<string> */
    private function list(string $dir, string|array $suffix, bool $blade): array
    {
        $suffixes = (array) $suffix;
        $key = "{$dir}|".implode(',', $suffixes);
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $base = $this->root.'/'.$dir;
        if (! is_dir($base) || is_link($base)) {
            return $this->cache[$key] = [];
        }

        $tree = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $entry): bool => ! $entry->isLink()
                && ! ($entry->isDir() && in_array($entry->getFilename(), self::IGNORED, true)),
        );

        $found = [];
        foreach (new RecursiveIteratorIterator($tree) as $file) {
            $name = $file->getFilename();
            $matches = false;
            foreach ($suffixes as $wanted) {
                $matches = $matches || str_ends_with($name, $wanted);
            }
            if (! $matches || (! $blade && str_ends_with($name, '.blade.php'))) {
                continue;
            }
            $found[] = $dir.'/'.str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
        }

        usort($found, strcmp(...));

        return $this->cache[$key] = $found;
    }
}
