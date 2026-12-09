<?php

namespace AbdullahDheir\Mapit\Inertia;

use AbdullahDheir\Mapit\Support\ProjectFiles;

/** Turns the module an `import` names into the component file in the project, if there is one. */
final class ComponentFiles
{
    private const EXTENSIONS = ['.vue', '.tsx', '.jsx', '.svelte'];

    /** @var array<string, true> */
    private array $known;

    public function __construct(ProjectFiles $files, private readonly AliasMap $aliases)
    {
        $this->known = array_fill_keys($files->frontend(), true);
    }

    public function resolve(string $specifier, string $fromFile): ?string
    {
        $path = $this->aliases->resolve($specifier, $fromFile);
        if ($path === null) {
            return null;
        }

        foreach (['', ...self::EXTENSIONS] as $extension) {
            if ($this->isComponent($path.$extension)) {
                return $path.$extension;
            }
        }
        foreach (self::EXTENSIONS as $extension) {
            if ($this->isComponent($path.'/index'.$extension)) {
                return $path.'/index'.$extension;
            }
        }

        return null;
    }

    /** The directory `@` stands for, without a trailing slash. */
    public function root(): string
    {
        return $this->aliases->all()['@'] ?? 'resources/js';
    }

    /** `@/Components/Nav.vue` for a file under the `@` directory, else the project path. */
    public function name(string $file): string
    {
        $root = $this->root().'/';

        return str_starts_with($file, $root) ? '@/'.substr($file, strlen($root)) : $file;
    }

    private function isComponent(string $file): bool
    {
        return isset($this->known[$file]) && in_array('.'.strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::EXTENSIONS, true);
    }
}
