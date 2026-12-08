<?php

namespace AbdullahDheir\Mapit\Middleware;

use AbdullahDheir\Mapit\Routes\ClassLocator;
use PhpParser\Node\Stmt;

/**
 * What a middleware demands of the visitor (ADR 0015). Decided by the class behind
 * the name; a name alone only ever gives an `inferred` rule. Rules are all required
 * together; the roles or abilities inside one rule are alternatives.
 */
final class AccessRules
{
    private const CLASSES = [
        'Illuminate\Auth\Middleware\Authenticate' => ['auth', 'framework'],
        'Illuminate\Auth\Middleware\AuthenticateWithBasicAuth' => ['auth', 'framework'],
        'Illuminate\Auth\Middleware\RedirectIfAuthenticated' => ['guest', 'framework'],
        'Illuminate\Auth\Middleware\Authorize' => ['can', 'framework'],
        'Spatie\Permission\Middleware\RoleMiddleware' => ['role', 'spatie'],
        'Spatie\Permission\Middleware\PermissionMiddleware' => ['permission', 'spatie'],
        'Spatie\Permission\Middleware\RoleOrPermissionMiddleware' => ['role_or_permission', 'spatie'],
        'Spatie\Permission\Middlewares\RoleMiddleware' => ['role', 'spatie'],
        'Spatie\Permission\Middlewares\PermissionMiddleware' => ['permission', 'spatie'],
        'Spatie\Permission\Middlewares\RoleOrPermissionMiddleware' => ['role_or_permission', 'spatie'],
    ];

    private const NAMES = ['auth' => 'auth', 'guest' => 'guest', 'role' => 'role', 'permission' => 'permission', 'role_or_permission' => 'role_or_permission'];

    public function __construct(private readonly MiddlewareRegistry $registry, private readonly ClassLocator $locator) {}

    /**
     * @param  string  $name  alias, group or class, without parameters
     * @param  list<string>  $parameters
     * @return list<array{mode: string, roles: list<string>, abilities: list<string>, confidence: string, via: string, subject?: string, guard?: string}>
     */
    public function for(string $name, array $parameters, int $depth = 0): array
    {
        $group = $this->registry->group($name);
        if ($group !== null) {
            $rules = [];
            foreach ($depth < 5 ? $group['members'] : [] as $member) {
                $rules = [...$rules, ...$this->for($member['middleware'], $member['parameters'], $depth + 1)];
            }

            return $rules;
        }

        $class = $this->registry->resolve($name)['class'] ?? null;
        $known = $class === null ? null : $this->known($class);
        if ($known !== null) {
            [$mode, $via] = $known;
            $confidence = 'certain';
        } elseif (isset(self::NAMES[$name])) {
            [$mode, $via, $confidence] = [self::NAMES[$name], 'alias-name', 'inferred'];
        } else {
            return [];
        }

        $rule = ['mode' => $mode, 'roles' => [], 'abilities' => [], 'confidence' => $confidence, 'via' => $via];
        $first = $parameters[0] ?? '';
        $values = $first === '' ? [] : explode('|', $first);

        if ($mode === 'can') {
            if ($first === '') {
                return [];
            }
            $rule['abilities'] = [$first];
            if (isset($parameters[1])) {
                $rule['subject'] = ltrim($parameters[1], '\\');
            }
        } elseif ($mode === 'role' || $mode === 'permission' || $mode === 'role_or_permission') {
            if ($values === []) {
                return [];
            }
            // `role_or_permission` lists names that may be either.
            $rule[$mode === 'permission' ? 'abilities' : 'roles'] = $values;
            if ($mode === 'role_or_permission') {
                $rule['abilities'] = $values;
            }
            if (isset($parameters[1])) {
                $rule['guard'] = $parameters[1];
            }
        }

        return [$rule];
    }

    /** @return array{0: string, 1: string}|null the class itself, or the first known parent of an app class */
    private function known(string $class): ?array
    {
        for ($depth = 0; $depth < 5; $depth++) {
            if (isset(self::CLASSES[$class])) {
                return self::CLASSES[$class];
            }
            $node = $this->locator->declaration($class)['node'] ?? null;
            if (! $node instanceof Stmt\Class_ || $node->extends === null) {
                return null;
            }
            $class = $node->extends->toString();
        }

        return null;
    }
}
