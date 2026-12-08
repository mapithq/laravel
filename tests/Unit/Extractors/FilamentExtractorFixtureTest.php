<?php

use AbdullahDheir\Mapit\Detect\Stack;
use AbdullahDheir\Mapit\Detect\StackDetector;
use AbdullahDheir\Mapit\Extractors\FilamentExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const FILAMENT_FIXTURE = __DIR__.'/../../Fixtures/apps/filament-admin';

function scanFilament(): Graph
{
    static $graph = null;

    return $graph ??= Scanner::staticOnly()->scan(FILAMENT_FIXTURE)->graph;
}

function filamentExpected(): ExpectedGraph
{
    return ExpectedGraph::fromFile(FILAMENT_FIXTURE.'/EXPECTED.md');
}

it('emits the expected nodes', function (string $type) {
    $report = ExpectedGraph::diff($type, filamentExpected()->nodeIds($type), ExpectedGraph::actualNodeIds(scanFilament(), $type));
    expect($report)->toBe('', "\n".$report);
})->with(['panel', 'resource', 'route', 'ui_element']);

it('defines panels and resources where they are declared', function (string $type) {
    $report = filamentExpected()->locationReport(scanFilament(), $type);
    expect($report)->toBe('', "\n".$report);
})->with(['panel', 'resource']);

it('names routes and labels elements as Filament does', function () {
    foreach (filamentExpected()->rows('route') as [$id, $name]) {
        expect(scanFilament()->node($id)?->meta['name'] ?? null)->toBe($name);
    }
    foreach (filamentExpected()->rows('ui_element') as [$id, $label]) {
        expect(scanFilament()->node($id)?->label)->toBe($label);
    }
});

it('emits the expected edges', function (string $type) {
    $report = ExpectedGraph::diff($type, filamentExpected()->edgeIds($type), ExpectedGraph::actualEdgeIds(scanFilament(), $type));
    expect($report)->toBe('', "\n".$report);
})->with(['registers', 'manages', 'renders', 'triggers', 'calls', 'writes', 'navigates_to', 'authorized_by']);

it('says which ability each permission checks', function () {
    $abilities = [];
    foreach (scanFilament()->edges() as $edge) {
        if ($edge->type->value === 'authorized_by') {
            $abilities["{$edge->from} {$edge->to}"] = $edge->meta['ability'];
        }
    }
    foreach (filamentExpected()->rows('authorized_by') as [$from, $to, $ability]) {
        expect($abilities["{$from} {$to}"] ?? null)->toBe($ability);
    }
});

it('marks the default save as a convention, and not an overridden one', function () {
    $via = [];
    foreach (scanFilament()->edges() as $edge) {
        $via[$edge->from] ??= [];
        $via[$edge->from][] = $edge->meta['via'] ?? null;
    }

    expect($via['controller_action:App\Filament\Resources\Posts\Pages\CreatePost@create'])->toBe(['convention'])
        ->and($via['controller_action:App\Filament\Resources\Posts\Pages\EditPost@save'])->not->toContain('convention');
});

it('records fields, actions and permission overrides on the resource', function () {
    $posts = scanFilament()->node('resource:App\Filament\Resources\Posts\PostResource')->meta;
    expect($posts['slug'])->toBe('posts')
        ->and($posts['form_fields'])->toBe(['title', 'body'])
        ->and($posts['table_columns'])->toBe(['title', 'status'])
        ->and($posts['filters'])->toBe(['status'])
        ->and(array_map(fn (array $a): string => "{$a['group']}:{$a['name']}", $posts['actions']))
        ->toBe(['record:edit', 'record:delete', 'record:publish', 'toolbar:delete', 'toolbar:archive']);

    $comments = scanFilament()->node('resource:App\Filament\Resources\CommentResource')->meta;
    expect($comments['permissions'])->toBe(['create' => false])
        ->and($comments['actions'][1])->toBe(['group' => 'bulk', 'name' => 'approve', 'class' => 'BulkAction']);
});

it('runs only for Filament 3 and later', function () {
    $extractor = new FilamentExtractor;

    expect($extractor->supports((new StackDetector)->detect(FILAMENT_FIXTURE)))->toBeTrue()
        ->and($extractor->supports(new Stack(hasFilament: true, filamentMajor: 2)))->toBeFalse()
        ->and($extractor->supports(new Stack))->toBeFalse();
});
