<?php

use AbdullahDheir\Mapit\Extractors\MigrationExtractor;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const MIGRATIONS_FIXTURE = __DIR__.'/../../Fixtures/apps/migrations';

function scanMigrations(): Graph
{
    $graph = new Graph;
    (new MigrationExtractor)->extract(ProjectFiles::for(MIGRATIONS_FIXTURE), $graph);

    return $graph;
}

/** @return array<string, array<string, mixed>> */
function columnsOf(string $table): array
{
    return array_column(scanMigrations()->node("table:{$table}")->meta['columns'], null, 'name');
}

it('matches the expected tables and foreign keys', function () {
    $expected = ExpectedGraph::fromFile(MIGRATIONS_FIXTURE.'/EXPECTED.md');
    $graph = scanMigrations();
    $ids = array_map(fn (Edge $e) => $e->id(), $graph->edges());

    $report = ExpectedGraph::diff('table', $expected->nodeIds('table'), ExpectedGraph::actualNodeIds($graph, 'table'))
        .ExpectedGraph::diff('references', $expected->nodeIds('references'), $ids)
        .$expected->locationReport($graph, 'table');

    expect($report)->toBe('', "\n".$report);
});

it('merges later changes into the table in filename order', function () {
    expect(array_keys(columnsOf('writers')))
        ->toBe(['id', 'name', 'handle', 'karma', 'active', 'seen_at', 'remember_token', 'email'])
        ->and(columnsOf('writers')['name'])->toBe(['name' => 'name', 'type' => 'string', 'nullable' => true])
        ->and(columnsOf('writers')['handle'])->toBe(['name' => 'handle', 'type' => 'string', 'nullable' => true, 'unique' => true]);
});

it('records types and defaults', function () {
    $columns = columnsOf('writers');

    expect($columns['karma'])->toBe(['name' => 'karma', 'type' => 'integer', 'nullable' => false, 'default' => 0])
        ->and($columns['active']['default'])->toBeTrue()
        ->and($columns['seen_at']['default'])->toBe('CURRENT_TIMESTAMP')
        ->and($columns['email']['default'])->toBe('none')
        ->and($columns['id'])->toBe(['name' => 'id', 'type' => 'id', 'nullable' => false]);
});

it('expands shorthands and flags what it cannot read', function () {
    $books = scanMigrations()->node('table:books');

    expect(array_keys(columnsOf('books')))
        ->toBe(['id', 'author_id', 'editor_id', 'publisher_id', 'subject_type', 'subject_id', 'created_at', 'updated_at'])
        ->and(columnsOf('books')['id']['primary'])->toBeTrue()
        ->and($books->meta['columns_partial'])->toBeTrue()
        ->and($books->meta['foreign_keys'])->toBe([
            ['column' => 'author_id', 'references' => 'writers.id', 'on_delete' => 'cascade'],
            ['column' => 'editor_id', 'references' => 'writers.id', 'on_delete' => 'set null'],
            ['column' => 'publisher_id', 'references' => 'publishers.id', 'on_delete' => 'restrict'],
        ]);
});

it('cites the foreign key line and says when the target is conventional', function () {
    $edges = [];
    foreach (scanMigrations()->edges() as $edge) {
        $edges[$edge->meta['column']] = $edge;
    }

    expect($edges['publisher_id']->evidence[0]->line)->toBe(16)
        ->and($edges['publisher_id']->meta)->not->toHaveKey('via')
        ->and($edges['author_id']->meta['via'])->toBe('convention')
        ->and($edges['editor_id']->meta)->not->toHaveKey('via');
});
