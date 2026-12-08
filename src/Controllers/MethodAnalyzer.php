<?php

namespace AbdullahDheir\Mapit\Controllers;

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Routes\ClassLocator;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;

/**
 * Walks one method or closure body in source order and states what it does. Types are
 * known only where the code says so (type-hints, `new`, `app(X::class)`, a model
 * returned by a query); calls on anything else are skipped. `$this->helper()` is
 * walked as part of the calling method.
 *
 * A type is `['class' => FQCN, 'via' => how it got there]`.
 */
final class MethodAnalyzer
{
    private const FACADES = 'Illuminate\Support\Facades\\';

    private const HTTP_VERBS = ['get', 'post', 'put', 'patch', 'delete', 'head'];

    private const DISPATCHES = ['dispatch', 'dispatchsync', 'dispatchafterresponse', 'dispatchif', 'dispatchunless'];

    private const NOTIFIES = ['notify', 'notifynow'];

    private const MAILS = ['send', 'sendnow', 'queue', 'later'];

    private const GATE_CHECKS = ['authorize', 'allows', 'denies', 'check', 'inspect'];

    /** @var list<Finding> */
    private array $findings = [];

    /** @var array<string, array{class: string, via: string}> local variables */
    private array $locals = [];

    /** @var array<string, array{class: string, via: string}> properties of `$this` */
    private array $properties = [];

    /** @var array<string, true> helpers already walked */
    private array $helpers = [];

    private string $class = '';

    private string $file = '';

    public function __construct(private readonly ClassLocator $locator, private readonly ClassKinds $kinds) {}

    /** @return list<Finding> empty when the app does not declare the method */
    public function method(string $class, string $method): array
    {
        $found = $this->find($class, $method);
        if ($found === null) {
            return [];
        }
        $this->reset($class, $found['file']);
        $this->properties = $this->propertiesOf($class);
        $this->helpers[strtolower($method)] = true;
        $this->body($found['node']);

        return $this->findings;
    }

    /** @return list<Finding> */
    public function closure(FunctionLike $closure, string $file): array
    {
        $this->reset('', $file);
        $this->body($closure);

        return $this->findings;
    }

    /** @return array{file: string, node: Stmt\ClassMethod}|null the method, own or inherited */
    public function find(string $class, string $method): ?array
    {
        for ($depth = 0; $depth < 6; $depth++) {
            $found = $this->locator->declaration($class);
            if ($found === null) {
                return null;
            }
            $node = $found['node']->getMethod($method);
            if ($node !== null) {
                return ['file' => $found['file'], 'node' => $node];
            }
            if (! $found['node'] instanceof Stmt\Class_ || $found['node']->extends === null) {
                return null;
            }
            $class = $found['node']->extends->toString();
        }

        return null;
    }

    private function reset(string $class, string $file): void
    {
        $this->findings = [];
        $this->locals = $this->properties = $this->helpers = [];
        $this->class = $class;
        $this->file = $file;
    }

    private function body(FunctionLike $function): void
    {
        foreach ($function->getParams() as $param) {
            $name = $param->var instanceof Expr\Variable && is_string($param->var->name) ? $param->var->name : null;
            if ($name === null) {
                continue;
            }
            unset($this->locals[$name]);
            $type = $this->typeName($param->type);
            if ($type === null) {
                continue;
            }
            $this->locals[$name] = ['class' => $type, 'via' => 'method-injection'];
        }
        foreach ($function->getStmts() ?? [] as $stmt) {
            $this->walk($stmt);
        }
    }

    private function walk(Node $node): void
    {
        if ($node instanceof Stmt\ClassLike) {
            return; // an anonymous class is not part of this method
        }
        if ($node instanceof Expr\Closure || $node instanceof Expr\ArrowFunction) {
            $outer = $this->locals;
            $this->body($node);
            $this->locals = $outer;

            return;
        }
        if ($node instanceof Expr\Assign && $node->var instanceof Expr\Variable && is_string($node->var->name)) {
            $this->walk($node->expr);
            $type = $this->typeOf($node->expr);
            if ($type === null) {
                unset($this->locals[$node->var->name]);
            } else {
                $this->locals[$node->var->name] = $type;
            }

            return;
        }
        // `$action(...)` on an injected invokable class runs its `__invoke`.
        if ($node instanceof Expr\FuncCall && $node->name instanceof Expr\Variable
            && ($type = $this->typeOf($node->name)) !== null) {
            $this->instanceChain($type, [['name' => '__invoke', 'args' => [], 'line' => $node->getStartLine(), 'function' => false]]);
        }
        if ($node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall
            || $node instanceof Expr\StaticCall || $node instanceof Expr\FuncCall) {
            [$root, $calls] = $this->flatten($node);
            $this->chain($root, $calls);
            if ($root instanceof Expr) {
                $this->children($root);
            }
            foreach ($calls as $call) {
                foreach ($call['args'] as $arg) {
                    $this->walk($arg);
                }
            }

            return;
        }
        $this->children($node);
    }

    private function children(Node $node): void
    {
        foreach ($node->getSubNodeNames() as $name) {
            foreach (is_array($node->$name) ? $node->$name : [$node->$name] as $child) {
                if ($child instanceof Node) {
                    $this->walk($child);
                }
            }
        }
    }

    /**
     * `A::b()->c()` => root `Name A`, calls b, c. `f()->g()` => root null, calls f (function), g.
     * `$x->y()` => root `$x`, calls y.
     *
     * @return array{0: Name|Expr|null, 1: list<array{name: string|null, args: list<Node\Arg>, line: int, function: bool}>}
     */
    private function flatten(Expr $expr): array
    {
        $calls = [];
        $call = static fn (?string $name, array $args, int $line, bool $function = false): array => compact('name', 'args', 'line', 'function');
        $args = static fn (Expr\CallLike $c): array => array_values(array_filter($c->args, static fn ($a): bool => $a instanceof Node\Arg));

        while ($expr instanceof Expr\MethodCall || $expr instanceof Expr\NullsafeMethodCall) {
            $name = $expr->name instanceof Identifier ? $expr->name->toString() : null;
            array_unshift($calls, $call($name, $args($expr), $expr->name->getStartLine()));
            $expr = $expr->var;
        }
        if ($expr instanceof Expr\StaticCall) {
            $name = $expr->name instanceof Identifier ? $expr->name->toString() : null;
            array_unshift($calls, $call($name, $args($expr), $expr->name->getStartLine()));

            return [$expr->class, $calls];
        }
        if ($expr instanceof Expr\FuncCall && $expr->name instanceof Name) {
            array_unshift($calls, $call($expr->name->getLast(), $args($expr), $expr->getStartLine(), true));

            return [null, $calls];
        }

        return [$expr, $calls];
    }

    /** @param  list<array{name: string|null, args: list<Node\Arg>, line: int, function: bool}>  $calls */
    private function chain(Name|Expr|null $root, array $calls): void
    {
        if ($calls === [] || $calls[0]['name'] === null) {
            return;
        }
        // `->notify()` is recognised by what is sent, so the receiver's type does not matter.
        if (! ($root instanceof Name && in_array($root->toString(), [self::FACADES.'Notification', 'Notification'], true))) {
            foreach ($calls as $position => $call) {
                if ($position > 0 || ! $call['function']) {
                    if (in_array(strtolower((string) $call['name']), self::NOTIFIES, true)) {
                        $this->sends($call['args'][0]->value ?? null, ClassKinds::NOTIFICATION, $call['line'], 'notify');
                    }
                }
            }
        }
        if ($root === null) {
            $this->functionChain($calls);
        } elseif ($root instanceof Name) {
            $this->staticChain($root->toString(), $calls);
        } elseif ($root instanceof Expr\Variable && $root->name === 'this') {
            $this->thisCall($calls[0]);
        } elseif (($type = $this->typeOf($root)) !== null) {
            $this->instanceChain($type, $calls);
        }
    }

    private function functionChain(array $calls): void
    {
        $first = $calls[0];
        $second = $calls[1] ?? null;
        $function = strtolower($first['name']);

        match (true) {
            $function === 'view' => $this->renders($first),
            $function === 'to_route' => $this->redirects($first),
            $function === 'redirect' && $second !== null && $second['name'] === 'route' => $this->redirects($second),
            $function === 'response' && $second !== null && $second['name'] === 'view' => $this->renders($second),
            $function === 'event' => $this->dispatchesArgument($first, EdgeType::Dispatches, 'event', ['via' => 'event-helper']),
            in_array($function, ['dispatch', 'dispatch_sync'], true) => $this->dispatchesArgument($first, EdgeType::Dispatches, 'job'),
            default => null,
        };

        if (! in_array($function, ['app', 'resolve'], true)) {
            return;
        }
        // app(X::class)->m() and app()->make(X::class)->m()
        $class = ClassKinds::classConstant($first['args'][0]->value ?? null);
        $rest = array_slice($calls, 1);
        if ($class === null && $second !== null && in_array($second['name'], ['make', 'get'], true)) {
            $class = ClassKinds::classConstant($second['args'][0]->value ?? null);
            $rest = array_slice($calls, 2);
        }
        if ($class !== null && $rest !== [] && $rest[0]['name'] !== null) {
            $this->instanceChain(['class' => $class, 'via' => 'container'], $rest);
        }
    }

    private function staticChain(string $class, array $calls): void
    {
        $first = $calls[0];
        $method = strtolower($first['name']);

        if (in_array(strtolower($class), ['self', 'static', 'parent'], true)) {
            $this->helper($first['name']);

            return;
        }

        $facade = str_starts_with($class, self::FACADES) ? substr($class, strlen(self::FACADES)) : $class;
        switch ($facade) {
            case 'Http':
                $this->http($calls);

                return;
            case 'View':
                if ($method === 'make') {
                    $this->renders($first);
                }

                return;
            case 'Redirect':
                if ($method === 'route') {
                    $this->redirects($first);
                }

                return;
            case 'Gate':
                // Gate::authorize(...) and Gate::forUser($u)->authorize(...)
                foreach ($calls as $call) {
                    if (in_array(strtolower((string) $call['name']), self::GATE_CHECKS, true)) {
                        $this->authorizes($call);
                    }
                }

                return;
            case 'Event':
                if ($method === 'dispatch') {
                    $this->dispatchesArgument($first, EdgeType::Dispatches, 'event', ['via' => 'facade']);
                }

                return;
            case 'Notification':
                $this->notifications($calls);

                return;
            case 'Mail':
                // Mail::to($u)->cc($x)->send(new M), Mail::mailer('x')->to($u)->queue(new M)
                foreach ($calls as $call) {
                    $name = strtolower((string) $call['name']);
                    if (in_array($name, self::MAILS, true)) {
                        // `later($delay, new M)` takes the mailable second.
                        $this->sends($call['args'][$name === 'later' ? 1 : 0]->value ?? null, ClassKinds::MAILABLE, $call['line'], 'mail-facade');
                    }
                }

                return;
            case 'Bus':
                if (in_array($method, self::DISPATCHES, true)) {
                    $this->dispatchesArgument($first, EdgeType::Dispatches, 'job');
                }

                return;
        }

        $kind = $this->kinds->of($class);
        if (in_array($method, self::DISPATCHES, true) && in_array($kind, [ClassKinds::JOB, ClassKinds::EVENT], true)) {
            $this->dispatches($kind, $class, $first['line']);
        } elseif ($kind === ClassKinds::MODEL) {
            $this->query($class, $calls);
        } else {
            $this->call(['class' => $class, 'via' => 'static'], $first);
        }
    }

    /** `Notification::send($users, new X)` and `Notification::route(...)->notify(new X)`. */
    private function notifications(array $calls): void
    {
        foreach ($calls as $call) {
            $name = strtolower((string) $call['name']);
            if (in_array($name, ['send', 'sendnow'], true)) {
                $this->sends($call['args'][1]->value ?? null, ClassKinds::NOTIFICATION, $call['line'], 'notification-facade');
            } elseif (in_array($name, self::NOTIFIES, true)) {
                $this->sends($call['args'][0]->value ?? null, ClassKinds::NOTIFICATION, $call['line'], 'on-demand');
            }
        }
    }

    /** Only a class the app declares as that kind: anything else is not guessed. */
    private function sends(?Expr $argument, string $kind, int $line, string $via): void
    {
        while ($argument instanceof Expr\MethodCall) {
            $argument = $argument->var; // (new X)->locale('ar')
        }
        $class = $argument === null ? null : ($this->typeOf($argument)['class'] ?? $this->factoryClass($argument));
        if ($class !== null && $this->kinds->of($class) === $kind) {
            $this->add(EdgeType::Dispatches, $kind, $class, $line, ['via' => $via]);
        }
    }

    /** `X::paid($order)`, a named constructor: only when its return type says it gives an `X`. */
    private function factoryClass(Expr $expr): ?string
    {
        if (! $expr instanceof Expr\StaticCall || ! $expr->class instanceof Name || ! $expr->name instanceof Identifier) {
            return null;
        }
        $class = $expr->class->toString();
        $type = $this->find($class, $expr->name->toString())['node']->returnType ?? null;

        return $type instanceof Name && in_array(strtolower($type->toString()), ['self', 'static', strtolower($class)], true) ? $class : null;
    }

    private function instanceChain(array $type, array $calls): void
    {
        if ($this->kinds->of($type['class']) === ClassKinds::MODEL) {
            $this->modelCalls($type['class'], $calls);
        } else {
            $this->call($type, $calls[0]);
        }
    }

    private function thisCall(array $call): void
    {
        match (true) {
            $call['name'] === 'authorize' && $this->find($this->class, 'authorize') === null => $this->authorizes($call),
            $call['name'] === 'dispatch' && $this->find($this->class, 'dispatch') === null => $this->dispatchesArgument($call, EdgeType::Dispatches, 'job'),
            default => $this->helper($call['name']),
        };
    }

    private function helper(string $method): void
    {
        if ($this->class === '' || isset($this->helpers[strtolower($method)])) {
            return;
        }
        $found = $this->find($this->class, $method);
        if ($found === null) {
            return;
        }
        $this->helpers[strtolower($method)] = true;
        [$locals, $file] = [$this->locals, $this->file];
        $this->locals = [];
        $this->file = $found['file'];
        $this->body($found['node']);
        [$this->locals, $this->file] = [$locals, $file];
    }

    private function call(array $type, array $call): void
    {
        $kind = $this->kinds->of($type['class']);
        if (! in_array($kind, [ClassKinds::SERVICE, ClassKinds::CONTRACT], true)) {
            return;
        }
        $contract = $kind === ClassKinds::CONTRACT;
        $this->add(
            EdgeType::Calls, 'service', $type['class'], $call['line'],
            ['method' => $call['name'], 'via' => $type['via']],
            nodeMeta: $contract ? ['interface' => true] : [],
            follow: $contract ? null : [$type['class'], $call['name']],
        );
    }

    /** A chain that starts at the model class. */
    private function query(string $model, array $calls): void
    {
        $first = $calls[0]['name'];
        $write = null;
        $one = false;
        foreach ($calls as $position => $call) {
            $name = (string) $call['name'];
            if (EloquentMethods::isWrite($name)) {
                $write = $call;
                break;
            }
            // After one model comes back, anything unlisted is a relation or the model's own method.
            if (($one && ! EloquentMethods::isInstanceRead($name)) || EloquentMethods::endsChain($name)) {
                break;
            }
            $one = $one || EloquentMethods::returnsOneModel($name);
        }

        if ($write !== null) {
            $this->add(EdgeType::Writes, 'model', $model, $write['line'], ['method' => $write['name']]);
        } elseif (EloquentMethods::isRead($first) || $this->find($model, 'scope'.ucfirst($first)) !== null) {
            $this->add(EdgeType::Reads, 'model', $model, $calls[0]['line'], ['method' => $first]);
        } elseif (! EloquentMethods::isNeutral($first)) {
            $this->add(EdgeType::Reads, 'model', $model, $calls[0]['line'], ['method' => $first, 'via' => 'unknown-method'], Confidence::Inferred);
        }
    }

    /** Calls on a model instance: only the method names that clearly hit the database. */
    private function modelCalls(string $model, array $calls): void
    {
        $name = (string) $calls[0]['name'];
        if (EloquentMethods::isWrite($name)) {
            $this->add(EdgeType::Writes, 'model', $model, $calls[0]['line'], ['method' => $name]);
        } elseif (EloquentMethods::isInstanceRead($name)) {
            $this->add(EdgeType::Reads, 'model', $model, $calls[0]['line'], ['method' => $name]);
        }
    }

    private function renders(array $call): void
    {
        $view = $this->literal($call['args'][0]->value ?? null);
        if ($view === null || $view === '') {
            return;
        }
        $view = str_replace('/', '.', $view);
        $this->findings[] = new Finding(EdgeType::Renders, "page:{$view}", $view, $this->file, $call['line']);
    }

    /** The target is `route:?:<name>`; the extractor swaps in the real route. */
    private function redirects(array $call): void
    {
        $name = $this->literal($call['args'][0]->value ?? null);
        if ($name === null || $name === '') {
            return;
        }
        $this->findings[] = new Finding(EdgeType::NavigatesTo, "route:?:{$name}", $name, $this->file, $call['line']);
    }

    private function authorizes(array $call): void
    {
        $ability = $this->literal($call['args'][0]->value ?? null);
        $subject = $call['args'][1]->value ?? null;
        if ($subject instanceof Expr\Array_) {
            $subject = $subject->items[0]->value ?? null;
        }
        if ($ability === null || $subject === null) {
            return;
        }
        $model = ClassKinds::classConstant($subject) ?? $this->typeOf($subject)['class'] ?? null;
        $policy = $model === null ? null : $this->kinds->policyFor($model);
        if ($policy !== null) {
            $this->add(EdgeType::AuthorizedBy, 'policy', $policy['class'], $call['line'], ['ability' => $ability, 'via' => $policy['via']]);
        }
    }

    /** `event(new X)`, `dispatch(new Job)`: the argument names the class. */
    private function dispatchesArgument(array $call, EdgeType $edge, string $kind, array $meta = []): void
    {
        $argument = $call['args'][0]->value ?? null;
        while ($argument instanceof Expr\MethodCall) {
            $argument = $argument->var; // (new Job)->onQueue('x')
        }
        $class = $argument === null ? null : ($this->typeOf($argument)['class'] ?? null);
        if ($class !== null) {
            $this->dispatches($kind, $class, $call['line'], $meta);
        }
    }

    private function dispatches(string $kind, string $class, int $line, array $meta = []): void
    {
        if ($kind === ClassKinds::JOB) {
            $meta = ['method' => 'handle'];
        }
        $this->add(EdgeType::Dispatches, $kind, $class, $line, $meta);
    }

    private function http(array $calls): void
    {
        $base = null;
        foreach ($calls as $call) {
            $verb = strtolower((string) $call['name']);
            if ($verb === 'baseurl') {
                $base = $this->literal($call['args'][0]->value ?? null);
            }
            if (! in_array($verb, self::HTTP_VERBS, true)) {
                continue;
            }
            $url = $call['args'][0]->value ?? null;
            $target = $url === null ? null : $this->target($url, $base);
            if ($target !== null) {
                [$key, $literal, $confidence] = $target;
                $this->findings[] = new Finding(
                    EdgeType::RequestsExternal, "external_api:{$key}", $key, $this->file, $call['line'],
                    array_filter(['http_method' => strtoupper($verb), 'url' => $literal]), $confidence,
                );
            }

            return;
        }
    }

    /** @return array{0: string, 1: string|null, 2: Confidence}|null host or config/env key, the full URL when literal */
    private function target(Expr $url, ?string $base): ?array
    {
        $literal = $this->literal($url);
        if ($literal !== null && $base !== null && ! preg_match('#^https?://#i', $literal)) {
            $literal = rtrim($base, '/').'/'.ltrim($literal, '/');
        }
        if ($literal !== null) {
            return preg_match('#^https?://([^/?\#:@{}]+)#i', $literal, $m) ? [strtolower($m[1]), $literal, Confidence::Certain] : null;
        }

        // The leftmost piece of a concatenation or interpolation decides the host.
        $head = $url;
        while ($head instanceof Expr\BinaryOp\Concat) {
            $head = $head->left;
        }
        if ($head instanceof Scalar\InterpolatedString) {
            $head = $head->parts[0];
        }
        $text = $head instanceof Node\InterpolatedStringPart ? $head->value : $this->literal($head);
        if ($text !== null) {
            // Only when the host is complete, i.e. something follows it in the literal part.
            return preg_match('#^https?://([^/?\#:@]+)[/?:]#i', $text, $m) ? [strtolower($m[1]), null, Confidence::Certain] : null;
        }
        if ($head instanceof Expr\FuncCall && $head->name instanceof Name && in_array($head->name->getLast(), ['config', 'env'], true)) {
            $key = $this->literal($head->getArgs()[0]->value ?? null);

            return $key === null ? null : [$head->name->getLast().':'.$key, null, Confidence::Inferred];
        }

        return null;
    }

    /** @return array{class: string, via: string}|null */
    private function typeOf(Expr $expr): ?array
    {
        if ($expr instanceof Expr\Variable) {
            return is_string($expr->name) ? ($this->locals[$expr->name] ?? null) : null;
        }
        if ($expr instanceof Expr\PropertyFetch) {
            return $expr->var instanceof Expr\Variable && $expr->var->name === 'this' && $expr->name instanceof Identifier
                ? ($this->properties[$expr->name->toString()] ?? null)
                : null;
        }
        if ($expr instanceof Expr\New_) {
            return $expr->class instanceof Name ? ['class' => $expr->class->toString(), 'via' => 'new'] : null;
        }
        if (! $expr instanceof Expr\FuncCall && ! $expr instanceof Expr\StaticCall && ! $expr instanceof Expr\MethodCall) {
            return null;
        }

        [$root, $calls] = $this->flatten($expr);
        if ($root === null && in_array($calls[0]['name'], ['app', 'resolve'], true) && count($calls) === 1) {
            $class = ClassKinds::classConstant($calls[0]['args'][0]->value ?? null);

            return $class === null ? null : ['class' => $class, 'via' => 'container'];
        }
        // Model::create(...), Model::where(...)->first(): the variable holds that model.
        if ($root instanceof Name && $this->kinds->of($root->toString()) === ClassKinds::MODEL
            && EloquentMethods::returnsOneModel((string) end($calls)['name'])) {
            return ['class' => $root->toString(), 'via' => 'query'];
        }

        return null;
    }

    /** @return array<string, array{class: string, via: string}> typed, promoted and constructor-assigned properties */
    private function propertiesOf(string $class): array
    {
        $found = $this->locator->declaration($class);
        if ($found === null || ! $found['node'] instanceof Stmt\Class_) {
            return [];
        }
        $node = $found['node'];
        $properties = $node->extends === null ? [] : $this->propertiesOf($node->extends->toString());

        foreach ($node->getProperties() as $property) {
            $type = $this->typeName($property->type);
            foreach ($property->props as $prop) {
                if ($type !== null) {
                    $properties[$prop->name->toString()] = ['class' => $type, 'via' => 'property'];
                }
            }
        }

        $constructor = $node->getMethod('__construct');
        if ($constructor === null) {
            return $properties;
        }
        $params = [];
        foreach ($constructor->params as $param) {
            $type = $this->typeName($param->type);
            if ($type === null || ! $param->var instanceof Expr\Variable || ! is_string($param->var->name)) {
                continue;
            }
            $params[$param->var->name] = $type;
            if ($param->flags !== 0) {
                $properties[$param->var->name] = ['class' => $type, 'via' => 'constructor-injection'];
            }
        }
        foreach ($constructor->stmts ?? [] as $stmt) {
            $assign = $stmt instanceof Stmt\Expression && $stmt->expr instanceof Expr\Assign ? $stmt->expr : null;
            if ($assign === null || ! $assign->var instanceof Expr\PropertyFetch || ! $assign->var->name instanceof Identifier) {
                continue;
            }
            $name = $assign->var->name->toString();
            if ($assign->expr instanceof Expr\Variable && is_string($assign->expr->name) && isset($params[$assign->expr->name])) {
                $properties[$name] = ['class' => $params[$assign->expr->name], 'via' => 'constructor-injection'];
            } elseif ($assign->expr instanceof Expr\New_ && $assign->expr->class instanceof Name) {
                $properties[$name] = ['class' => $assign->expr->class->toString(), 'via' => 'new'];
            }
        }

        return $properties;
    }

    /** A single class type (`?Foo` too); unions, intersections and built-ins are not one class. */
    public function typeName(?Node $type): ?string
    {
        if ($type instanceof Node\NullableType) {
            $type = $type->type;
        }

        return $type instanceof Name && ! $type->isSpecialClassName() ? $type->toString() : null;
    }

    private function literal(?Node $expr): ?string
    {
        return $expr instanceof Scalar\String_ ? $expr->value : null;
    }

    private function add(EdgeType $edge, string $type, string $class, int $line, array $meta = [], Confidence $confidence = Confidence::Certain, array $nodeMeta = [], ?array $follow = null): void
    {
        $this->findings[] = new Finding(
            $edge, "{$type}:{$class}", substr(strrchr('\\'.$class, '\\'), 1), $this->file, $line, $meta, $confidence, $nodeMeta, $follow,
        );
    }
}
