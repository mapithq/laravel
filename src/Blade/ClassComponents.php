<?php

namespace AbdullahDheir\Mapit\Blade;

use AbdullahDheir\Mapit\Routes\ClassLocator;
use Illuminate\Support\Str;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * `<x-name>` backed by `App\View\Components\Name`: what its `render()` returns,
 * read from the source. The class is never instantiated.
 */
final class ClassComponents
{
    private const NAMESPACE = 'App\\View\\Components\\';

    public function __construct(private readonly ClassLocator $locator) {}

    /** The component class for a tag, which Laravel prefers over an anonymous view. */
    public function classOf(string $tag): ?string
    {
        $parts = array_map(Str::studly(...), explode('.', $tag));
        $class = self::NAMESPACE.implode('\\', $parts);

        // `<x-card>` may also live at `Components\Card\Card`.
        foreach ([$class, $class.'\\'.end($parts)] as $candidate) {
            if ($this->locator->declaration($candidate) !== null) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Each literal result of `render()`. A computed one is left out.
     *
     * @return list<array{view: ?string, template: ?string, file: string, line: int}>
     */
    public function renders(string $class, int $depth = 0): array
    {
        $found = $this->locator->declaration($class);
        if ($found === null || $depth > 5) {
            return [];
        }
        $method = $found['node']->getMethod('render');
        if ($method === null) {
            $parent = $found['node'] instanceof Stmt\Class_ ? $found['node']->extends?->toString() : null;

            return $parent === null ? [] : $this->renders($parent, $depth + 1);
        }

        $renders = [];
        foreach ((new NodeFinder)->findInstanceOf($method->stmts ?? [], Stmt\Return_::class) as $return) {
            $result = $return->expr === null ? null : $this->result($return->expr);
            if ($result !== null) {
                $renders[] = [...$result, 'file' => $found['file']];
            }
        }

        return $renders;
    }

    /** @return array{view: ?string, template: ?string, line: int}|null */
    private function result(Expr $expr): ?array
    {
        // `view('x')->with(...)`
        while ($expr instanceof Expr\MethodCall && ! $this->isCall($expr, 'view')) {
            $expr = $expr->var;
        }

        if ($expr instanceof String_) {
            return preg_match('/<|@|\{\{/', $expr->value) ? $this->inline($expr) : $this->view($expr);
        }
        if (! $expr instanceof Expr\CallLike || $expr->isFirstClassCallable()) {
            return null;
        }
        $first = $expr->getArgs()[0]->value ?? null;
        if (! $first instanceof String_) {
            return null;
        }

        $facade = $expr instanceof Expr\StaticCall && $expr->class instanceof Name ? $expr->class->getLast() : null;
        if ($facade === 'Blade' && $this->isCall($expr, 'render')) {
            return $this->inline($first);
        }

        return ($facade === 'View' && $this->isCall($expr, 'make'))
            || $this->isCall($expr, 'view') ? $this->view($first) : null;
    }

    private function isCall(Expr\CallLike $call, string $name): bool
    {
        $called = $call instanceof Expr\New_ ? null : $call->name;

        return ($called instanceof Identifier || $called instanceof Name) && strcasecmp($called->toString(), $name) === 0;
    }

    /** @return array{view: string, template: null, line: int} */
    private function view(String_ $name): array
    {
        return ['view' => str_replace('/', '.', $name->value), 'template' => null, 'line' => $name->getStartLine()];
    }

    /** @return array{view: null, template: string, line: int}|null null when its lines cannot be mapped to the file */
    private function inline(String_ $template): ?array
    {
        $heredoc = in_array($template->getAttribute('kind'), [String_::KIND_HEREDOC, String_::KIND_NOWDOC], true);
        $line = $template->getStartLine() + ($heredoc ? 1 : 0);
        // Escaped `\n` would invent lines the file does not have.
        if (substr_count($template->value, "\n") > $template->getEndLine() - $line) {
            return null;
        }

        return ['view' => null, 'template' => $template->value, 'line' => $line];
    }
}
