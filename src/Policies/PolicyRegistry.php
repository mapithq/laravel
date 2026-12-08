<?php

namespace AbdullahDheir\Mapit\Policies;

use AbdullahDheir\Mapit\Controllers\ClassKinds;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/** `Gate::policy(Model::class, Policy::class)` calls and `$policies` arrays in `app/`. */
final class PolicyRegistry
{
    /** @var array<string, array{model: string, policy: string, file: string, line: int}>|null keyed by lower-cased model */
    private ?array $registrations = null;

    public function __construct(private readonly ProjectFiles $files) {}

    /** @return array<string, array{model: string, policy: string, file: string, line: int}> */
    public function all(): array
    {
        if ($this->registrations !== null) {
            return $this->registrations;
        }

        $this->registrations = [];
        foreach ($this->files->app() as $file) {
            foreach ((new NodeFinder)->find($this->files->stmts($file), static fn (Node $n): bool => $n instanceof Expr\StaticCall || $n instanceof Stmt\Property) as $node) {
                if ($node instanceof Stmt\Property) {
                    $default = $node->props[0]->default;
                    if ($node->props[0]->name->toString() === 'policies' && $default instanceof Expr\Array_) {
                        foreach ($default->items as $item) {
                            $this->register($item->key, $item->value, $file, $item->getStartLine());
                        }
                    }
                } elseif ($node->class instanceof Node\Name && $node->class->toString() === 'Illuminate\Support\Facades\Gate'
                    && $node->name instanceof Node\Identifier && $node->name->toString() === 'policy' && count($node->getArgs()) === 2) {
                    $this->register($node->getArgs()[0]->value, $node->getArgs()[1]->value, $file, $node->getStartLine());
                }
            }
        }

        return $this->registrations;
    }

    private function register(?Expr $model, Expr $policy, string $file, int $line): void
    {
        $model = ClassKinds::classConstant($model);
        $policy = ClassKinds::classConstant($policy);
        if ($model !== null && $policy !== null) {
            $this->registrations[strtolower($model)] = ['model' => $model, 'policy' => $policy, 'file' => $file, 'line' => $line];
        }
    }
}
