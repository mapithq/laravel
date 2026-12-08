<?php

namespace AbdullahDheir\Mapit\Controllers;

use AbdullahDheir\Mapit\Routes\ClassLocator;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/** `queued`, `queue` and `connection` of a class, from literals only. */
final class QueueMeta
{
    private const INTERFACES = ['Illuminate\Contracts\Queue\ShouldQueue', 'Illuminate\Contracts\Queue\ShouldQueueAfterCommit'];

    /** @return array{queued?: true, queue?: string, connection?: string} */
    public static function of(ClassKinds $kinds, ClassLocator $locator, string $class): array
    {
        if (! $kinds->implements($class, ...self::INTERFACES)) {
            return [];
        }
        $meta = ['queued' => true];
        // The nearest declaration wins, so walk from the class up to its parents.
        for ($depth = 0; $depth < 6; $depth++) {
            $found = $locator->declaration($class);
            if ($found === null || ! $found['node'] instanceof Stmt\Class_) {
                break;
            }
            $meta += self::declared($found['node']);
            if ($found['node']->extends === null) {
                break;
            }
            $class = $found['node']->extends->toString();
        }

        return $meta;
    }

    /** @return array{queue?: string, connection?: string} */
    private static function declared(Stmt\Class_ $class): array
    {
        $meta = [];
        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $prop) {
                $name = $prop->name->toString();
                if (in_array($name, ['queue', 'connection'], true) && $prop->default instanceof Scalar\String_) {
                    $meta[$name] = $prop->default->value;
                }
            }
        }

        $constructor = $class->getMethod('__construct');
        foreach ((new NodeFinder)->findInstanceOf($constructor->stmts ?? [], Expr\MethodCall::class) as $call) {
            $key = $call->name instanceof Identifier ? ['onQueue' => 'queue', 'onConnection' => 'connection'][$call->name->toString()] ?? null : null;
            $value = $call->getArgs()[0]->value ?? null;
            if ($key !== null && $call->var instanceof Expr\Variable && $call->var->name === 'this' && $value instanceof Scalar\String_) {
                $meta[$key] = $value->value;
            }
        }

        $returns = (new NodeFinder)->findInstanceOf($class->getMethod('viaQueue')->stmts ?? [], Stmt\Return_::class);
        if (count($returns) === 1 && $returns[0]->expr instanceof Scalar\String_) {
            $meta['queue'] = $returns[0]->expr->value;
        }

        return $meta;
    }
}
