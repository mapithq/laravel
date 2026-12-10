<?php

namespace AbdullahDheir\Mapit\Doctor\Checks;

use AbdullahDheir\Mapit\Doctor\GraphIndex;
use AbdullahDheir\Mapit\Doctor\Problem;
use AbdullahDheir\Mapit\Doctor\Routes;
use AbdullahDheir\Mapit\Doctor\Severity;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\NodeType;

/**
 * An app route that nothing in the app leads to: no link, form, button, redirect
 * or panel (a route rendering a page a panel or resource registers sits in its navigation). Possibly dead, possibly reached from outside (bookmarks, emails,
 * webhooks), so it is low severity. API routes and the home page are skipped.
 */
final class OrphanedRoutes implements Check
{
    public const CODE = 'orphaned_route';

    public function run(GraphIndex $index): iterable
    {
        foreach ($index->nodes(NodeType::Route) as $route) {
            if (! Routes::ownedByApp($route) || Routes::uri($route) === '/' || Routes::isApi($route, $index)) {
                continue;
            }
            if ($index->incoming($route->id, EdgeType::NavigatesTo, EdgeType::SubmitsTo, EdgeType::Registers) !== [] || $this->inPanel($route->id, $index)) {
                continue;
            }

            yield new Problem(
                self::CODE, Severity::Low,
                Routes::describe($route).' is not linked, submitted to or redirected to from anywhere in the app.',
                $route->file, $route->line,
                'If only outside callers use it (bookmarks, emails, webhooks), leave it. Otherwise remove the route and its action.',
                $route->id,
            );
        }
    }

    private function inPanel(string $route, GraphIndex $index): bool
    {
        foreach ($index->outgoing($route, EdgeType::Renders) as $edge) {
            if ($index->incoming($edge->to, EdgeType::Registers) !== []) {
                return true;
            }
        }

        return false;
    }
}
