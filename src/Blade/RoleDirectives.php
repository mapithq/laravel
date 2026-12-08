<?php

namespace AbdullahDheir\Mapit\Blade;

use PhpParser\Node\Expr;

/**
 * Spatie's Blade conditions (`PermissionServiceProvider::registerBladeExtensions()`).
 * Each is a `Blade::if`, so it also has `@unless…`, `@else…` and `@end…` forms.
 */
final class RoleDirectives
{
    private const CONDITIONS = ['role', 'hasrole', 'hasanyrole', 'hasallroles', 'hasexactroles', 'haspermission'];

    /** @return array{0: 'open'|'else'|'end', 1: string, 2: bool}|null kind, condition, negated */
    public static function parse(string $directive): ?array
    {
        foreach (self::CONDITIONS as $condition) {
            $found = match ($directive) {
                $condition => ['open', $condition, false],
                "unless{$condition}" => ['open', $condition, true],
                "else{$condition}" => ['else', $condition, false],
                "end{$condition}", "endunless{$condition}" => ['end', $condition, false],
                default => null,
            };
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /** @return list<string> the names asked for; empty when any of them is not a literal */
    public static function values(?Expr $expr): array
    {
        $values = $expr instanceof Expr\Array_
            ? array_map(static fn ($item) => Expressions::string($item->value), $expr->items)
            : explode('|', (string) Expressions::string($expr));

        return in_array(null, $values, true) || in_array('', $values, true) ? [] : array_values($values);
    }

    /**
     * The access rules (ADR 0015 shape) of the role frames among `$guards`.
     *
     * @param  list<array<string, mixed>>  $guards
     * @return list<array<string, mixed>>
     */
    public static function rules(array $guards): array
    {
        $rules = [];
        foreach ($guards as $guard) {
            $condition = $guard['condition'] ?? null;
            if ($condition === null) {
                continue;
            }
            $permission = $condition === 'haspermission';
            $rules[] = [
                'mode' => $permission ? 'permission' : 'role',
                'roles' => $permission ? [] : $guard['values'],
                'abilities' => $permission ? $guard['values'] : [],
                'match' => in_array($condition, ['hasallroles', 'hasexactroles'], true) ? 'all' : 'any',
                'confidence' => $guard['values'] === [] ? 'inferred' : 'certain',
                'via' => "@{$condition}",
                ...(($guard['negated'] ?? false) ? ['negated' => true] : []),
            ];
        }

        return $rules;
    }
}
