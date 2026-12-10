<?php

namespace AbdullahDheir\Mapit\Doctor\Checks;

use AbdullahDheir\Mapit\Doctor\GraphIndex;
use AbdullahDheir\Mapit\Doctor\Problem;
use AbdullahDheir\Mapit\Doctor\Severity;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;

/**
 * A public method of a class in app/Http/Controllers that no route calls. The graph
 * only holds routed actions, so the controllers are read from the files. A class
 * with no routed method at all is reported once, not once per method.
 */
final class UnroutedActions implements Check
{
    public const CODE = 'unrouted_action';

    private const DIRECTORY = 'app/Http/Controllers/';

    /** Public methods Laravel calls itself, or that controllers inherit as helpers. */
    private const FRAMEWORK = ['middleware', 'callaction', 'getmiddleware', 'authorize', 'validate', 'dispatch'];

    public function run(GraphIndex $index): iterable
    {
        if ($index->files === null) {
            return;
        }
        $routed = [];
        foreach ($index->nodes(NodeType::ControllerAction) as $action) {
            if ($index->incoming($action->id, EdgeType::HandledBy, EdgeType::Triggers) !== []) {
                $routed[Node::canonicalId($action->id)] = true;
            }
        }

        $finder = new NodeFinder;
        foreach ($index->files->app() as $file) {
            if (! str_starts_with($file, self::DIRECTORY)) {
                continue;
            }
            foreach ($finder->findInstanceOf($index->files->stmts($file), Class_::class) as $class) {
                if ($class->isAbstract() || $class->namespacedName === null) {
                    continue;
                }
                yield from $this->unrouted($class, $class->namespacedName->toString(), $file, $routed);
            }
        }
    }

    /**
     * @param  array<string, true>  $routed
     * @return iterable<Problem>
     */
    private function unrouted(Class_ $class, string $name, string $file, array $routed): iterable
    {
        $short = $class->name?->toString() ?? $name;
        $unrouted = [];
        $public = 0;
        foreach ($class->getMethods() as $method) {
            if (! $this->isAction($method)) {
                continue;
            }
            $public++;
            if (! isset($routed[Node::canonicalId("controller_action:{$name}@{$method->name->toString()}")])) {
                $unrouted[] = $method;
            }
        }
        if ($unrouted === []) {
            return;
        }

        if (count($unrouted) === $public) {
            yield new Problem(
                self::CODE, Severity::Low,
                "Controller {$short} has no route: none of its ".count($unrouted).' public method(s) is called by one.',
                $file, $class->getStartLine(),
                'Add routes for it, or delete the controller if it is no longer used.',
            );

            return;
        }

        foreach ($unrouted as $method) {
            yield new Problem(
                self::CODE, Severity::Low,
                "{$short}::{$method->name->toString()}() is public, but no route calls it.",
                $file, $method->getStartLine(),
                'Add a route for it, make it private if it is a helper, or delete it.',
            );
        }
    }

    private function isAction(ClassMethod $method): bool
    {
        $name = strtolower($method->name->toString());

        return $method->isPublic() && ! $method->isStatic() && ! $method->isAbstract()
            && ($name === '__invoke' || ! str_starts_with($name, '__'))
            && ! in_array($name, self::FRAMEWORK, true);
    }
}
