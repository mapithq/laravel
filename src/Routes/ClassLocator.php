<?php

namespace AbdullahDheir\Mapit\Routes;

use AbdullahDheir\Mapit\Support\PhpParserFactory;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;

/**
 * Finds where a class and its method are declared, from the app's own PSR-4 map
 * (`composer.json`; `App\` => `app/` when absent). Inherited methods are found by
 * following `extends` inside the app. Static only: nothing is autoloaded.
 */
final class ClassLocator
{
    /** @var array<string, string>|null prefix => relative dir */
    private ?array $map = null;

    /** @var array<string, list<Node\Stmt>|null> */
    private array $parsed = [];

    public function __construct(private readonly ProjectFiles $files) {}

    /** @return array{file: string, line: int}|null location of `$method` (or null when not declared in the app) */
    public function method(string $class, string $method, int $depth = 0): ?array
    {
        $found = $depth > 5 ? null : $this->declaration($class);
        if ($found === null) {
            return null;
        }
        ['file' => $file, 'node' => $declaration] = $found;

        foreach ($declaration->stmts as $stmt) {
            if ($stmt instanceof ClassMethod && strcasecmp($stmt->name->toString(), $method) === 0) {
                return ['file' => $file, 'line' => $stmt->name->getStartLine()];
            }
        }

        $parent = $declaration instanceof Node\Stmt\Class_ ? $declaration->extends : null;

        return $parent === null ? null : $this->method($parent->toString(), $method, $depth + 1);
    }

    /** @return array{file: string, node: ClassLike}|null the app's declaration of `$class` */
    public function declaration(string $class): ?array
    {
        $class = ltrim($class, '\\');
        $file = $this->fileOf($class);
        if ($file === null) {
            return null;
        }

        $node = (new NodeFinder)->findFirst(
            $this->stmts($file),
            static fn (Node $n): bool => $n instanceof ClassLike
                && strcasecmp($n->namespacedName?->toString() ?? '', $class) === 0,
        );

        return $node instanceof ClassLike ? ['file' => $file, 'node' => $node] : null;
    }

    private function fileOf(string $class): ?string
    {
        foreach ($this->map() as $prefix => $dir) {
            if (! str_starts_with($class, $prefix)) {
                continue;
            }
            $relative = $dir.'/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            if (is_file($this->files->path($relative))) {
                return $relative;
            }
        }

        return null;
    }

    /** @return array<string, string> longest prefix first */
    private function map(): array
    {
        if ($this->map !== null) {
            return $this->map;
        }

        $map = [];
        $composer = @file_get_contents($this->files->path('composer.json'));
        $data = $composer === false ? null : json_decode($composer, true);
        foreach (['autoload', 'autoload-dev'] as $section) {
            foreach ((array) ($data[$section]['psr-4'] ?? []) as $prefix => $dirs) {
                foreach ((array) $dirs as $dir) {
                    $map[(string) $prefix] = trim((string) $dir, '/');
                }
            }
        }
        if ($map === []) {
            $map = ['App\\' => 'app'];
        }
        uksort($map, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return $this->map = $map;
    }

    /** @return list<Node\Stmt> */
    public function stmts(string $file): array
    {
        return $this->parsed[$file] ??= PhpParserFactory::parse($this->files->read($file))->stmts;
    }
}
