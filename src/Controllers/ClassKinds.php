<?php

namespace AbdullahDheir\Mapit\Controllers;

use AbdullahDheir\Mapit\Routes\ClassLocator;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * What a class of the app is, read from its declaration and its ancestry. Classes the
 * app does not declare have no kind (null), so nothing is guessed about them. Also
 * resolves a model's policy.
 */
final class ClassKinds
{
    public const MODEL = 'model';

    public const FORM_REQUEST = 'form_request';

    public const JOB = 'job';

    public const EVENT = 'event';

    public const SERVICE = 'service';

    public const CONTRACT = 'interface';

    /** Mailables, resources, listeners, controllers, policies, enums, ...: never a service. */
    public const OTHER = 'other';

    /** @var array<string, string|null> */
    private array $kinds = [];

    /** @var array<string, string>|null lower-cased model => policy */
    private ?array $registered = null;

    public function __construct(private readonly ClassLocator $locator, private readonly ProjectFiles $files) {}

    public function of(string $class): ?string
    {
        $key = strtolower($class);
        if (! array_key_exists($key, $this->kinds)) {
            $this->kinds[$key] = $this->classify($class);
        }

        return $this->kinds[$key];
    }

    /** @return array{class: string, via: string}|null */
    public function policyFor(string $model): ?array
    {
        $registered = $this->registeredPolicies()[strtolower($model)] ?? null;
        if ($registered !== null) {
            return ['class' => $registered, 'via' => 'registered'];
        }

        $at = strrpos($model, '\\');
        $namespace = $at === false ? '' : substr($model, 0, $at);
        $short = $at === false ? $model : substr($model, $at + 1);
        foreach (["{$namespace}\\Policies\\{$short}Policy", "App\\Policies\\{$short}Policy"] as $candidate) {
            if ($this->locator->declaration($candidate) !== null) {
                return ['class' => $candidate, 'via' => 'convention'];
            }
        }

        return null;
    }

    private function classify(string $class): ?string
    {
        $found = $this->locator->declaration($class);
        if ($found === null) {
            return null;
        }
        if ($found['node'] instanceof Stmt\Interface_) {
            return self::CONTRACT;
        }
        if (! $found['node'] instanceof Stmt\Class_) {
            return self::OTHER;
        }

        [$external, $interfaces, $traits] = $this->lineage($found['node']);
        $short = $external === null ? '' : substr(strrchr('\\'.$external, '\\'), 1);

        if ($external === 'Illuminate\Foundation\Http\FormRequest') {
            return self::FORM_REQUEST;
        }
        if (in_array($short, ['Model', 'Pivot', 'MorphPivot', 'Authenticatable'], true)
            || in_array($external, ['Illuminate\Foundation\Auth\User', 'Illuminate\Notifications\DatabaseNotification'], true)) {
            return self::MODEL;
        }
        if (preg_match('/\\\\(Listeners|Mail|Notifications|Policies|Http|Exceptions)\\\\/', "\\{$class}") || str_ends_with($class, 'Policy')) {
            return self::OTHER;
        }
        if ($external !== null && (str_starts_with($external, 'Illuminate\\') || str_ends_with($short, 'Exception'))) {
            return self::OTHER;
        }
        if (in_array('Illuminate\Foundation\Events\Dispatchable', $traits, true)) {
            return self::EVENT;
        }
        if (in_array('Illuminate\Contracts\Queue\ShouldQueue', $interfaces, true)
            || array_intersect(['Illuminate\Foundation\Queue\Queueable', 'Illuminate\Foundation\Bus\Dispatchable'], $traits) !== []) {
            return self::JOB;
        }
        if (str_contains("\\{$class}", '\\Events\\')) {
            return self::EVENT;
        }
        // A "model" with a parent we cannot see: unknown, so not a service either.
        if (str_contains("\\{$class}", '\\Models\\') && $external !== null) {
            return self::OTHER;
        }

        return self::SERVICE;
    }

    /** @return array{0: string|null, 1: list<string>, 2: list<string>} first parent outside the app, interfaces, traits */
    private function lineage(Stmt\Class_ $class): array
    {
        $interfaces = $traits = [];
        $external = null;
        for ($depth = 0; $depth < 10; $depth++) {
            foreach ($class->implements as $name) {
                $interfaces[] = $name->toString();
            }
            foreach ($class->getTraitUses() as $use) {
                foreach ($use->traits as $name) {
                    $traits[] = $name->toString();
                }
            }
            if ($class->extends === null) {
                break;
            }
            $parent = $this->locator->declaration($class->extends->toString());
            if ($parent === null || ! $parent['node'] instanceof Stmt\Class_) {
                $external = $class->extends->toString();
                break;
            }
            $class = $parent['node'];
        }

        return [$external, $interfaces, $traits];
    }

    /**
     * `Gate::policy(Model::class, Policy::class)` calls and `$policies` arrays in `app/`.
     *
     * @return array<string, string>
     */
    private function registeredPolicies(): array
    {
        if ($this->registered !== null) {
            return $this->registered;
        }

        $this->registered = [];
        foreach ($this->files->app() as $file) {
            foreach ((new NodeFinder)->find($this->locator->stmts($file), static fn (Node $n): bool => $n instanceof Expr\StaticCall || $n instanceof Stmt\Property) as $node) {
                if ($node instanceof Stmt\Property) {
                    $default = $node->props[0]->default;
                    if ($node->props[0]->name->toString() === 'policies' && $default instanceof Expr\Array_) {
                        foreach ($default->items as $item) {
                            $this->register($item->key, $item->value);
                        }
                    }
                } elseif ($node->class instanceof Node\Name && $node->class->toString() === 'Illuminate\Support\Facades\Gate'
                    && $node->name instanceof Node\Identifier && $node->name->toString() === 'policy' && count($node->getArgs()) === 2) {
                    $this->register($node->getArgs()[0]->value, $node->getArgs()[1]->value);
                }
            }
        }

        return $this->registered;
    }

    private function register(?Expr $model, Expr $policy): void
    {
        $model = self::classConstant($model);
        $policy = self::classConstant($policy);
        if ($model !== null && $policy !== null) {
            $this->registered[strtolower($model)] = $policy;
        }
    }

    /** `Foo::class` => `Foo`. */
    public static function classConstant(?Expr $expr): ?string
    {
        return $expr instanceof Expr\ClassConstFetch && $expr->class instanceof Node\Name
            && $expr->name instanceof Node\Identifier && $expr->name->toString() === 'class'
                ? $expr->class->toString()
                : null;
    }
}
