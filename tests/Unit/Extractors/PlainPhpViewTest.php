<?php

use Mapit\Scanner;
use Mapit\ScanResult;
use Mapit\Support\ProjectFiles;

const PHP_VIEWS_FIXTURE = __DIR__.'/../../Fixtures/apps/php-views';

function phpViewsScan(): ScanResult
{
    static $result = null;

    return $result ??= Scanner::staticOnly()->scan(PHP_VIEWS_FIXTURE);
}

it('maps a view name to blade.php first, then php', function () {
    $names = ProjectFiles::for(PHP_VIEWS_FIXTURE)->viewNames();

    expect($names)->toMatchArray([
        'orders.index' => 'resources/views/orders/index.blade.php',
        'orders.archive' => 'resources/views/orders/archive.php',
        'orders.partials.note_box' => 'resources/views/orders/partials/note_box.php',
        'orders.partials.summary' => 'resources/views/orders/partials/summary.blade.php',
    ]);
});

it('treats a .php view as an existing page that is not scanned as Blade', function () {
    $graph = phpViewsScan()->graph;

    $page = $graph->node('page:orders.partials.note_box');
    expect($page->file)->toBe('resources/views/orders/partials/note_box.php')
        ->and($page->line)->toBe(1)
        ->and($page->meta)->toMatchArray(['plain_php' => true])
        ->and($page->meta['unresolved'] ?? false)->toBeFalse();

    // Nothing inside the .php files becomes an element: they are not Blade.
    $ids = array_map(static fn ($node): string => $node->id, $graph->nodes());
    expect(array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'ui_element:'))))->toBe(['ui_element:orders.partials.summary:link:GET:orders.index']);
});

it('resolves an include and a controller view to a .php file', function () {
    $graph = phpViewsScan()->graph;
    $ids = array_map(static fn ($edge): string => $edge->id(), $graph->edges());

    expect($ids)->toContain('page:orders.index|includes|page:orders.partials.note_box')
        ->and($ids)->toContain('controller_action:App\Http\Controllers\OrderController@archive|renders|page:orders.archive')
        ->and($graph->node('page:orders.archive')->file)->toBe('resources/views/orders/archive.php');
});

it('prefers the blade.php view when both exist, and reads only that one', function () {
    $graph = phpViewsScan()->graph;

    expect($graph->node('page:orders.partials.summary')->file)->toBe('resources/views/orders/partials/summary.blade.php')
        ->and($graph->node('page:orders.partials.summary')->meta)->not->toHaveKey('plain_php')
        ->and($graph->node('ui_element:orders.partials.summary:link:GET:orders.index'))->not->toBeNull();
});

it('still reports a view that has no file in any extension', function () {
    $problems = phpViewsScan()->metadata['problems'];
    $missing = array_values(array_filter($problems, static fn (array $p): bool => str_contains($p['message'], 'was not found')));

    expect($missing)->toHaveCount(1)
        ->and($missing[0]['message'])->toContain('orders.partials.gone')
        ->and($missing[0]['file'])->toBe('resources/views/orders/index.blade.php');
});

it('resolves a .php view whose file name has a hyphen', function () {
    $graph = phpViewsScan()->graph;
    $ids = array_map(static fn ($edge): string => $edge->id(), $graph->edges());

    expect(ProjectFiles::for(PHP_VIEWS_FIXTURE)->viewNames())->toHaveKey('orders.partials.note-box')
        ->and($ids)->toContain('page:orders.index|includes|page:orders.partials.note-box')
        ->and($graph->node('page:orders.partials.note-box')->file)->toBe('resources/views/orders/partials/note-box.php')
        ->and($graph->node('page:orders.partials.note-box')->meta['unresolved'] ?? false)->toBeFalse();
});
