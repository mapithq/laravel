<?php

use AbdullahDheir\Mapit\Extractors\ModelExtractor;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const MODELS_FIXTURE = __DIR__.'/../../Fixtures/apps/models';

function scanModels(): Graph
{
    $graph = new Graph;
    (new ModelExtractor)->extract(ProjectFiles::for(MODELS_FIXTURE), $graph);

    return $graph;
}

function modelMeta(string $name): array
{
    return scanModels()->node("model:App\\Models\\{$name}")->meta;
}

function relation(string $from, string $name): ?Edge
{
    foreach (scanModels()->edges() as $edge) {
        if ($edge->from === "model:App\\Models\\{$from}" && ($edge->meta['name'] ?? null) === $name) {
            return $edge;
        }
    }

    return null;
}

it('matches the expected nodes and edges', function () {
    $expected = ExpectedGraph::fromFile(MODELS_FIXTURE.'/EXPECTED.md');
    $graph = scanModels();

    $relations = array_values(array_map(
        fn (Edge $e) => $e->id(),
        array_filter($graph->edges(), fn (Edge $e) => $e->type->value === 'relates_to'),
    ));

    $report = ExpectedGraph::diff('model', $expected->nodeIds('model'), ExpectedGraph::actualNodeIds($graph, 'model'))
        .ExpectedGraph::diff('table', $expected->nodeIds('table'), ExpectedGraph::actualNodeIds($graph, 'table'))
        .ExpectedGraph::diff('maps_to_table', $expected->edgeIds('maps_to_table'), ExpectedGraph::actualEdgeIds($graph, 'maps_to_table'))
        .ExpectedGraph::diff('relates_to', $expected->nodeIds('relates_to'), $relations)
        .$expected->locationReport($graph, 'model')
        .$expected->locationReport($graph, 'table');

    expect($report)->toBe('', "\n".$report);

    foreach ($expected->rows('relates_to') as [$id, $type, $at]) {
        $edge = array_values(array_filter($graph->edges(), fn (Edge $e) => $e->id() === $id))[0];
        expect($edge->meta['relation'])->toBe($type, $id)
            ->and("{$edge->evidence[0]->file}:{$edge->evidence[0]->line}")->toBe($at, $id);
    }
});

it('names the table from the property, the convention or not at all', function () {
    expect(modelMeta('Profile'))->toMatchArray(['table' => 'user_profiles', 'table_resolved_by' => 'property'])
        ->and(modelMeta('Post'))->toMatchArray(['table' => 'posts', 'table_resolved_by' => 'convention'])
        ->and(modelMeta('PostTag')['table'])->toBe('post_tag')
        ->and(modelMeta('Tag')['table'])->toBe('content.tags')
        ->and(modelMeta('Label'))->not->toHaveKey('table');
});

it('records fillable, guarded and casts', function () {
    expect(modelMeta('User')['fillable'])->toBe(['name', 'email'])
        ->and(modelMeta('User')['casts'])->toBe([
            'email_verified_at' => 'datetime', 'is_admin' => 'boolean',
            'password' => 'hashed', 'status' => 'App\Models\Status',
        ])
        ->and(modelMeta('Post')['guarded'])->toBe(['id'])
        ->and(modelMeta('Profile'))->not->toHaveKey('fillable')
        ->and(modelMeta('Profile')['fillable_partial'])->toBeTrue()
        ->and(modelMeta('Comment')['morph_to'])->toBe(['commentable']);
});

it('records literal keys as written and conventional keys as such', function (string $from, string $name, array $meta) {
    $actual = relation($from, $name)->meta;
    unset($actual['name'], $actual['relation']);

    expect($actual)->toEqual($meta);
})->with([
    'literal' => ['User', 'writtenPosts', ['foreign_key' => 'author_id']],
    'hasOne' => ['User', 'profile', ['foreign_key' => 'user_id', 'via' => 'convention']],
    'belongsTo, from the method name' => ['Post', 'author', ['foreign_key' => 'author_id', 'via' => 'convention']],
    'named argument' => ['Profile', 'owner', ['foreign_key' => 'owner_id', 'via' => 'convention']],
    'custom primary key' => ['Tag', 'posts', ['foreign_key' => 'tag_uuid', 'via' => 'convention']],
    'pivot' => ['Post', 'tags', ['foreign_key' => 'post_id', 'pivot_table' => 'post_tag']],
    'morph, no key' => ['Post', 'comments', []],
]);

it('has an EXPECTED.md whose file:line references point at real lines', function () {
    preg_match_all('/([\w.\/-]+\.php):(\d+)/', file_get_contents(MODELS_FIXTURE.'/EXPECTED.md'), $matches, PREG_SET_ORDER);

    foreach ($matches as [$ref, $path, $line]) {
        $lines = file(MODELS_FIXTURE.'/'.$path, FILE_IGNORE_NEW_LINES);
        expect(trim($lines[(int) $line - 1] ?? ''))->not->toBe('', "{$ref} points at a blank line");
    }
});
