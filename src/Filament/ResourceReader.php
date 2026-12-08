<?php

namespace AbdullahDheir\Mapit\Filament;

use AbdullahDheir\Mapit\Controllers\ClassKinds;
use AbdullahDheir\Mapit\Controllers\MethodAnalyzer;
use AbdullahDheir\Mapit\Routes\ClassLocator;
use Illuminate\Support\Str;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;

/** What a resource class declares: its model, slug, pages and permission overrides. */
final class ResourceReader
{
    private const PERMISSIONS = [
        'canViewAny' => 'viewAny', 'canView' => 'view', 'canCreate' => 'create',
        'canEdit' => 'update', 'canDelete' => 'delete', 'canDeleteAny' => 'deleteAny',
    ];

    public function __construct(
        private readonly ClassLocator $locator,
        private readonly ClassKinds $kinds,
        private readonly MethodAnalyzer $analyzer,
    ) {}

    /** @return array{class: string, via: ?string}|null `$model`, else Filament's naming convention when that model exists */
    public function model(string $resource): ?array
    {
        $declared = ClassKinds::classConstant($this->property($resource, 'model'));
        if ($declared !== null) {
            return ['class' => $declared, 'via' => null];
        }
        $guess = 'App\\Models\\'.preg_replace('/Resource$/', '', substr(strrchr('\\'.$resource, '\\'), 1));

        return $this->kinds->of($guess) === ClassKinds::MODEL ? ['class' => $guess, 'via' => 'convention'] : null;
    }

    /** `$slug`, else the class name as Filament derives it. */
    public function slug(string $resource): string
    {
        $slug = $this->property($resource, 'slug');
        if ($slug instanceof String_) {
            return trim($slug->value, '/');
        }

        $short = substr(strrchr('\\'.$resource, '\\'), 1);
        $namespace = substr($resource, 0, (int) strrpos($resource, '\\'));
        $path = str_contains($resource, '\\Resources\\') ? Str::afterLast($resource, '\\Resources\\') : $short;
        // `Posts\PostResource` is `posts`, not `posts/posts`.
        if (Str::pluralStudly(Str::beforeLast($short, 'Resource')) === substr(strrchr('\\'.$namespace, '\\'), 1)) {
            $path = str_contains($namespace, '\\Resources\\') ? Str::afterLast($namespace, '\\Resources\\') : substr(strrchr('\\'.$namespace, '\\'), 1);
        } else {
            $path = Str::pluralStudly(Str::beforeLast($path, 'Resource'));
        }

        return implode('/', array_map(static fn (string $part): string => Str::slug(Str::kebab($part)), explode('\\', $path)));
    }

    /** A standalone page's slug: `$slug`, else its class name. */
    public function pageSlug(string $page): string
    {
        $slug = $this->property($page, 'slug');

        return $slug instanceof String_ ? trim($slug->value, '/') : Str::slug(Str::kebab(substr(strrchr('\\'.$page, '\\'), 1)));
    }

    /** @return array<string, array{class: string, path: string, file: string, line: int}> `getPages()`, by key */
    public function pages(string $resource): array
    {
        $found = $this->analyzer->find($resource, 'getPages');
        $pages = [];
        foreach ($found['node']->stmts ?? [] as $stmt) {
            if (! $stmt instanceof Stmt\Return_ || ! $stmt->expr instanceof Expr\Array_) {
                continue;
            }
            foreach ($stmt->expr->items as $item) {
                $call = $item->value;
                $path = $call instanceof Expr\StaticCall ? ($call->args[0]->value ?? null) : null;
                if ($item->key instanceof String_ && $path instanceof String_ && $call->class instanceof Name) {
                    $pages[$item->key->value] = ['class' => $call->class->toString(), 'path' => $path->value, 'file' => $found['file'], 'line' => $item->getStartLine()];
                }
            }
        }

        return $pages;
    }

    /** The class behind `protected static string $resource` on a page. */
    public function resourceOf(string $page): ?string
    {
        return ClassKinds::classConstant($this->property($page, 'resource'));
    }

    /**
     * The `canX()` methods the resource overrides: a literal answer, or `custom`.
     *
     * @return array<string, bool|string> by ability
     */
    public function permissions(string $resource): array
    {
        $permissions = [];
        foreach (self::PERMISSIONS as $method => $ability) {
            $found = $this->analyzer->find($resource, $method);
            if ($found === null) {
                continue;
            }
            $stmts = $found['node']->stmts ?? [];
            $value = count($stmts) === 1 && $stmts[0] instanceof Stmt\Return_ && $stmts[0]->expr instanceof Expr\ConstFetch
                ? $stmts[0]->expr->name->toLowerString() : null;
            $permissions[$ability] = match ($value) {
                'true' => true,
                'false' => false,
                default => 'custom',
            };
        }

        return $permissions;
    }

    private function property(string $class, string $name): ?Expr
    {
        for ($depth = 0; $depth < 6; $depth++) {
            $node = $this->locator->declaration($class)['node'] ?? null;
            if (! $node instanceof Stmt\Class_) {
                return null;
            }
            foreach ($node->getProperties() as $property) {
                foreach ($property->props as $prop) {
                    if ($prop->name->toString() === $name) {
                        return $prop->default;
                    }
                }
            }
            if ($node->extends === null) {
                return null;
            }
            $class = $node->extends->toString();
        }

        return null;
    }
}
