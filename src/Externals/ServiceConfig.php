<?php

namespace AbdullahDheir\Mapit\Externals;

use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;

/**
 * What `config/services.php` and `config/filesystems.php` state literally. The files
 * are parsed, never run: key names are read, `env()` calls and their defaults are not.
 */
final class ServiceConfig
{
    public const SERVICES_FILE = 'config/services.php';

    private const HOST_KEYS = ['url', 'endpoint', 'base_url', 'base_uri'];

    /** @var array<string, array{keys: list<string>, line: int, host: string|null}>|null */
    private ?array $services = null;

    /** @var array<string, Expr>|null */
    private ?array $filesystems = null;

    public function __construct(private readonly ProjectFiles $files) {}

    /** @return array<string, array{keys: list<string>, line: int, host: string|null}> */
    public function services(): array
    {
        if ($this->services !== null) {
            return $this->services;
        }
        $this->services = [];
        foreach ($this->returned(self::SERVICES_FILE) as $name => $value) {
            $keys = $this->keys("services.{$name}", $value);
            sort($keys, SORT_STRING);
            $this->services[$name] = ['keys' => $keys, 'line' => $value->getStartLine(), 'host' => $this->host($value)];
        }

        return $this->services;
    }

    public function diskDriver(string $disk): ?string
    {
        $disks = $this->items($this->filesystems()['disks'] ?? null);

        return $this->literal($this->items($disks[$disk] ?? null)['driver'] ?? null);
    }

    public function defaultDisk(): ?string
    {
        return $this->literal($this->filesystems()['default'] ?? null);
    }

    public function cloudDisk(): ?string
    {
        return $this->literal($this->filesystems()['cloud'] ?? null);
    }

    /** @return array<string, Expr> */
    private function filesystems(): array
    {
        return $this->filesystems ??= $this->returned('config/filesystems.php');
    }

    /** @return array<string, Expr> the entries of the file's `return [...]` */
    private function returned(string $file): array
    {
        if (! is_file($this->files->path($file))) {
            return [];
        }
        foreach ($this->files->stmts($file) as $stmt) {
            if ($stmt instanceof Stmt\Return_) {
                return $this->items($stmt->expr);
            }
        }

        return [];
    }

    /** @return array<string, Expr> string-keyed entries of an array literal */
    private function items(?Expr $array): array
    {
        $items = [];
        foreach ($array instanceof Expr\Array_ ? $array->items : [] as $item) {
            if ($item->key instanceof Scalar\String_) {
                $items[$item->key->value] = $item->value;
            }
        }

        return $items;
    }

    /** @return list<string> dotted names of the leaves */
    private function keys(string $prefix, Expr $value): array
    {
        $keys = [];
        foreach ($this->items($value) as $name => $child) {
            array_push($keys, ...$this->keys("{$prefix}.{$name}", $child));
        }

        return $keys === [] ? [$prefix] : $keys;
    }

    /** Only a plain string counts: an `env()` default is a value, not a statement about the host. */
    private function host(Expr $service): ?string
    {
        $items = $this->items($service);
        foreach (self::HOST_KEYS as $key) {
            $url = $this->literal($items[$key] ?? null);
            if ($url !== null && preg_match('#^(?:https?://)?((?:[a-z0-9-]+\.)+[a-z]{2,})(?:[/:?]|$)#i', $url, $m)) {
                return strtolower($m[1]);
            }
        }

        return null;
    }

    private function literal(?Expr $expr): ?string
    {
        return $expr instanceof Scalar\String_ ? $expr->value : null;
    }
}
