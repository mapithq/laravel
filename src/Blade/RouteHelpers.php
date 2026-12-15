<?php

namespace Mapit\Blade;

use Mapit\Support\AppFunctions;
use Mapit\Support\NameWrapper;
use Mapit\Support\NameWrapperReader;
use Mapit\Support\ProjectFiles;
use PhpParser\Node\Expr;
use PhpParser\PrettyPrinter\Standard;

/**
 * The app's own wrappers around `route()`: `{{ shopRoute('orders.update', $order) }}` is
 * `route('panel.orders.update', $order)` (ADR 0037). The name is built from the prefix the
 * function adds, so the link is `inferred`, as the app's own function may change it at run time.
 */
final class RouteHelpers
{
    /** @var array<string, NameWrapper|false> */
    private array $wrappers = [];

    private function __construct(private readonly AppFunctions $functions) {}

    public static function of(ProjectFiles $files): self
    {
        return new self(AppFunctions::of($files));
    }

    /**
     * @param  list<Expr>  $args  the arguments of the call, as written in the template
     * @return Target|null null when the function is not a `route()` wrapper
     */
    public function target(string $function, array $args): ?Target
    {
        $key = strtolower($function);
        if ($key === 'route' || $key === 'to_route') {
            return null;
        }
        if (! isset($this->wrappers[$key])) {
            $declaration = $this->functions->find($function);
            $this->wrappers[$key] = $declaration === null ? false : (NameWrapperReader::read($this->functions, $declaration, 'route') ?? false);
        }
        $wrapper = $this->wrappers[$key];
        if ($wrapper === false) {
            return null;
        }

        $literal = Expressions::string($args[0] ?? null);
        $name = $literal === null ? null : $wrapper->name($literal);
        if ($name === null) {
            $dead = $literal === null ? null : $wrapper->deadName($literal);

            return new Target(
                Target::DYNAMIC, $dead, via: "helper:{$wrapper->function}", reason: match (true) {
                    ! isset($args[0]), $literal === '' => 'no_argument',
                    $literal === null => 'non_literal_argument',
                    $wrapper->prefixUnreadable => 'prefix_unreadable',
                    default => 'strip_leaves_space',
                },
                guarded: $dead !== null && $wrapper->guarded,
                call: $dead === null ? null : "{$wrapper->function}('{$literal}')",
                wrapperAt: $dead === null ? null : "{$wrapper->file}:{$wrapper->line}",
            );
        }
        $params = $wrapper->paramsIndex !== null && isset($args[$wrapper->paramsIndex])
            ? (new Standard)->prettyPrintExpr($args[$wrapper->paramsIndex])
            : null;

        return new Target(Target::NAME, $name, $params, via: "helper:{$wrapper->function}", inferred: true, guarded: $wrapper->guarded);
    }
}
