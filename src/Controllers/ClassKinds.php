<?php

namespace AbdullahDheir\Mapit\Controllers;

use AbdullahDheir\Mapit\Policies\PolicyRegistry;
use AbdullahDheir\Mapit\Routes\ClassLocator;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;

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

    public const NOTIFICATION = 'notification';

    public const MAILABLE = 'mailable';

    public const SERVICE = 'service';

    public const CONTRACT = 'interface';

    /** A Livewire component, Filament pages included. */
    public const LIVEWIRE = 'livewire';

    /** Resources, listeners, controllers, policies, enums, ...: never a service. */
    public const OTHER = 'other';

    /** @var array<string, string|null> */
    private array $kinds = [];

    private ?PolicyRegistry $policies = null;

    public function __construct(private readonly ClassLocator $locator, private readonly ProjectFiles $files) {}

    public function of(string $class): ?string
    {
        $key = strtolower($class);
        if (! array_key_exists($key, $this->kinds)) {
            $this->kinds[$key] = $this->classify($class);
        }

        return $this->kinds[$key];
    }

    /** The first parent the app does not declare (`Filament\Resources\Resource`), if any. */
    public function externalParent(string $class): ?string
    {
        $found = $this->locator->declaration($class);

        return $found !== null && $found['node'] instanceof Stmt\Class_ ? $this->lineage($found['node'])[0] : null;
    }

    /** Whether the class, or a parent in the app, implements `$interface`. */
    public function implements(string $class, string ...$interfaces): bool
    {
        $found = $this->locator->declaration($class);

        return $found !== null && $found['node'] instanceof Stmt\Class_
            && array_intersect($interfaces, $this->lineage($found['node'])[1]) !== [];
    }

    /** @return array{class: string, via: string}|null */
    public function policyFor(string $model): ?array
    {
        $registered = $this->registrations()[strtolower($model)]['policy'] ?? null;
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

    private function isRegisteredPolicy(string $class): bool
    {
        foreach ($this->registrations() as $registration) {
            if (strcasecmp($registration['policy'], $class) === 0) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, array{model: string, policy: string, file: string, line: int}> */
    private function registrations(): array
    {
        $this->policies ??= new PolicyRegistry($this->files);

        return $this->policies->all();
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
        if ($external !== null && preg_match('/^(Livewire\\\\(Volt\\\\)?Component$|Filament\\\\(Resources\\\\)?Pages\\\\)/', $external)) {
            return self::LIVEWIRE;
        }
        // Filament's own building blocks are mapped by FilamentExtractor, not as services.
        if ($external !== null && preg_match('/^Filament\\\\(PanelProvider$|Resources\\\\Resource$|Widgets\\\\)/', $external)) {
            return self::OTHER;
        }
        if ($external === 'Illuminate\Notifications\Notification') {
            return self::NOTIFICATION;
        }
        if ($external === 'Illuminate\Mail\Mailable') {
            return self::MAILABLE;
        }
        if (preg_match('/\\\\(Listeners|Mail|Notifications|Policies|Http|Exceptions)\\\\/', "\\{$class}") || $this->isRegisteredPolicy($class)) {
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

    /** `Foo::class` => `Foo`. */
    public static function classConstant(?Expr $expr): ?string
    {
        return $expr instanceof Expr\ClassConstFetch && $expr->class instanceof Node\Name
            && $expr->name instanceof Node\Identifier && $expr->name->toString() === 'class'
                ? $expr->class->toString()
                : null;
    }
}
