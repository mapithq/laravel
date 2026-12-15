<?php

use Mapit\Scanner;
use Mapit\ScanResult;

const DEAD_NAMES_FIXTURE = __DIR__.'/../../Fixtures/apps/app-helpers-2';

function deadNameScan(): ScanResult
{
    static $result = null;

    return $result ??= Scanner::staticOnly()->scan(DEAD_NAMES_FIXTURE, 'app');
}

/** @return array<string, array<string, mixed>> the `broken_link` problems by `file:line` */
function deadNameProblems(): array
{
    $found = [];
    foreach (deadNameScan()->metadata['problems'] as $problem) {
        $found["{$problem['code']} {$problem['file']}:{$problem['line']}"] = $problem;
    }

    return $found;
}

it('keeps the built name on the element and draws no edge for it', function () {
    $graph = deadNameScan()->graph;
    $guarded = $graph->node('ui_element:panel.dead:link:GET:?');
    $raw = $graph->node('ui_element:panel.dead:link:GET:?~2');

    expect($guarded->meta['target_name'])->toBe('panel. orders.show')
        ->and($guarded->meta['target_reason'])->toBe('strip_leaves_space')
        ->and($guarded->meta['target_guarded'])->toBeTrue()
        ->and($guarded->meta['target_wrapper_at'])->toBe('app/helpers.php:7')
        ->and($raw->meta)->not->toHaveKey('target_guarded')
        ->and($raw->meta['target_wrapper_at'])->toBe('app/helpers.php:16');

    foreach ($graph->edges() as $edge) {
        expect($edge->from)->not->toStartWith('ui_element:panel.dead:link:GET:?');
    }
});

it('reports an unguarded wrapper with a dead name as a high broken link', function () {
    $problem = deadNameProblems()['broken_link resources/views/panel/dead.blade.php:2'];

    expect($problem['severity'])->toBe('high')
        ->and($problem['message'])->toBe('"Cancel" points to shopRouteRaw(\'panel.orders.show\'), which builds the route name "panel. orders.show": no route can have a space, so the page fails to render.')
        ->and($problem['fix'])->toBe('Call shopRouteRaw(\'orders.show\') without the prefix, or fix the str_replace in shopRouteRaw (app/helpers.php:16).');
});

it('reports a form that submits through a dead name', function () {
    $problem = deadNameProblems()['broken_link resources/views/panel/dead.blade.php:4'];

    expect($problem['severity'])->toBe('high')
        ->and($problem['message'])->toContain('"Save" submits to shopRouteRaw(\'panel.orders.update\')');
});

it('words a link in a view named form as a link, not a form', function () {
    $problem = deadNameProblems()['broken_link resources/views/form.blade.php:1'];

    expect($problem['message'])->toStartWith('"Open" points to shopRouteRaw(\'panel.orders.show\')');
});

it('reports a guarded wrapper with a dead name as a medium broken link: the link is empty', function () {
    $problem = deadNameProblems()['broken_link resources/views/panel/dead.blade.php:1'];

    expect($problem['severity'])->toBe('medium')
        ->and($problem['message'])->toBe('"Approve" points to shopRoute(\'panel.orders.show\'), which builds the route name "panel. orders.show": no route can have a space, so the link is empty.')
        ->and($problem['fix'])->toBe('Call shopRoute(\'orders.show\') without the prefix, or fix the str_replace in shopRoute (app/helpers.php:7).')
        ->and($problem['node'])->toStartWith('ui_element:panel.dead:link:GET:?');
});

it('reports nothing for a wrapper call that builds a real name', function () {
    $lines = array_map(static fn (array $p): string => $p['file'].':'.$p['line'], array_filter(
        deadNameScan()->metadata['problems'], static fn (array $p): bool => $p['code'] === 'broken_link',
    ));

    expect(array_values($lines))->toEqualCanonicalizing([
        'resources/views/panel/dead.blade.php:1',
        'resources/views/panel/dead.blade.php:2',
        'resources/views/panel/dead.blade.php:4',
        'resources/views/form.blade.php:1',
    ]);
});
