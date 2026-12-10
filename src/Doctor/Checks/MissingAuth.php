<?php

namespace AbdullahDheir\Mapit\Doctor\Checks;

use AbdullahDheir\Mapit\Doctor\GraphIndex;
use AbdullahDheir\Mapit\Doctor\Problem;
use AbdullahDheir\Mapit\Doctor\Routes;
use AbdullahDheir\Mapit\Doctor\Severity;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;

/**
 * A route with no access middleware while every other route of the same
 * controller has some: usually a route left outside the `auth` group. Siblings
 * are the routes of one controller class. Left alone, since they are often public on
 * purpose: controllers with more than one open route or fewer than two siblings, and
 * sign-in flows (login, register, password reset, verification, OAuth callbacks).
 */
final class MissingAuth implements Check
{
    public const CODE = 'missing_auth';

    private const SIGN_IN = '/(?:^|[\s\/.\-_])(?:log-?in|sign-?in|sign-?up|register|registration|password|forgot|reset|verify|verification|callback|oauth|webhooks?|two-factor|otp|magic)(?:$|[\s\/.\-_{])/i';

    public function run(GraphIndex $index): iterable
    {
        /** @var array<string, array{class: string, routes: list<Node>}> $byController */
        $byController = [];
        foreach ($index->nodes(NodeType::Route) as $route) {
            if (! Routes::ownedByApp($route)) {
                continue;
            }
            foreach ($index->outgoing($route->id, EdgeType::HandledBy) as $edge) {
                $class = $index->graph->node($edge->to)?->meta['class'] ?? null;
                if (is_string($class)) {
                    $byController[strtolower($class)]['class'] = $class;
                    $byController[strtolower($class)]['routes'][] = $route;
                }
            }
        }

        foreach ($byController as ['class' => $class, 'routes' => $routes]) {
            $open = array_filter($routes, static fn (Node $r): bool => Routes::accessModes($r) === []);
            if (count($open) !== 1 || count($routes) < 3) {
                continue; // all protected, or more than one open route: a pattern, not a slip
            }
            $route = reset($open);
            if (preg_match(self::SIGN_IN, Routes::uri($route).' '.($route->meta['name'] ?? '')) === 1) {
                continue;
            }
            $modes = array_unique(array_merge(...array_map(Routes::accessModes(...), $routes)));
            if (in_array('guest', $modes, true)) {
                continue; // login-style controllers mix guest and auth on purpose
            }
            $siblings = count($routes) - 1;
            $short = substr((string) strrchr('\\'.$class, '\\'), 1);
            sort($modes);

            yield new Problem(
                self::CODE, Severity::Medium,
                Routes::describe($route)." has no access middleware, but the other {$siblings} route(s) of {$short} require ".implode(', ', $modes).'.',
                $route->file, $route->line,
                "Move it into the group its siblings use, or add ->middleware('auth'). If it is public on purpose, ignore this.",
                $route->id,
            );
        }
    }
}
