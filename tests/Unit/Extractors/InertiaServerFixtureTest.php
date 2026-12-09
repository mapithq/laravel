<?php

use AbdullahDheir\Mapit\Detect\Stack;
use AbdullahDheir\Mapit\Detect\StackDetector;
use AbdullahDheir\Mapit\Extractors\InertiaExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Scanner;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const INERTIA_VUE_FIXTURE = __DIR__.'/../../Fixtures/apps/inertia-vue';

function scanInertiaVue(): Graph
{
    static $graph = null;

    return $graph ??= Scanner::staticOnly()->scan(INERTIA_VUE_FIXTURE)->graph;
}

function inertiaVueExpected(): ExpectedGraph
{
    return ExpectedGraph::fromFile(INERTIA_VUE_FIXTURE.'/EXPECTED.md');
}

/** `—` in EXPECTED.md means "nothing". */
function inertiaCell(string $cell): ?string
{
    return $cell === '—' ? null : $cell;
}

it('emits the expected nodes', function (string $type) {
    $report = ExpectedGraph::diff($type, inertiaVueExpected()->nodeIds($type), ExpectedGraph::actualNodeIds(scanInertiaVue(), $type));
    expect($report)->toBe('', "\n".$report);
})->with(['page', 'middleware']);

it('defines each page at the component file its name resolves to', function (string $type) {
    $report = inertiaVueExpected()->locationReport(scanInertiaVue(), $type);
    expect($report)->toBe('', "\n".$report);
})->with(['page', 'middleware']);

it('emits the expected edges', function (string $type) {
    $report = ExpectedGraph::diff($type, inertiaVueExpected()->edgeIds($type), ExpectedGraph::actualEdgeIds(scanInertiaVue(), $type));
    expect($report)->toBe('', "\n".$report);
})->with(['renders', 'navigates_to']);

it('records the client and how the file was found', function () {
    foreach (inertiaVueExpected()->rows('page_meta') as [$id, $client, $via]) {
        $meta = scanInertiaVue()->node($id)?->meta ?? [];

        expect($meta['client'] ?? null)->toBe(inertiaCell($client), $id)
            ->and($meta['file_via'] ?? null)->toBe(inertiaCell($via), $id);
    }
});

it('keeps the props a page gets, keys only, with their lazy flags', function () {
    foreach (inertiaVueExpected()->rows('props') as [$id, $props, $flags, $complete]) {
        $meta = scanInertiaVue()->node($id)?->meta ?? [];

        $actualFlags = [];
        foreach ($meta['prop_flags'] ?? [] as $key => $list) {
            $actualFlags[] = "{$key}=".implode('+', $list);
        }

        expect(implode(', ', $meta['props'] ?? []))->toBe(inertiaCell($props) ?? '', $id)
            ->and(implode(', ', $actualFlags))->toBe(inertiaCell($flags) ?? '', $id)
            ->and($meta['props_complete'] ?? null)->toBe($complete === 'yes', $id);
    }
});

it('puts the shared props on the middleware that shares them', function () {
    foreach (inertiaVueExpected()->rows('shared_props') as [$id, $paths]) {
        expect(implode(', ', scanInertiaVue()->node($id)?->meta['shared_props'] ?? []))->toBe($paths);
    }
});

it('points the evidence at the call that names the page', function () {
    $edges = [];
    foreach (scanInertiaVue()->edges() as $edge) {
        if ($edge->type->value === 'renders' && str_starts_with($edge->to, 'page:inertia::')) {
            $edges["{$edge->from}>{$edge->to}"] = $edge;
        }
    }

    $show = $edges['controller_action:App\Http\Controllers\OrderController@show>page:inertia::Orders/Show']->evidence[0];
    $helper = $edges['controller_action:App\Http\Controllers\AccountController@billing>page:inertia::Account/Billing']->evidence[0];
    $route = $edges['route:GET:/about>page:inertia::About']->evidence[0];

    expect([$show->file, $show->line])->toBe(['app/Http/Controllers/OrderController.php', 32])
        ->and($show->snippet)->toContain("Inertia::render('Orders/Show'")
        ->and([$helper->file, $helper->line])->toBe(['app/Http/Controllers/AccountController.php', 22])
        ->and([$route->file, $route->line])->toBe(['routes/web.php', 9])
        ->and($edges['route:GET:/about>page:inertia::About']->meta['via'])->toBe('Route::inertia');
});

it('reads no page from a route or call whose component is not a literal', function () {
    $pages = ExpectedGraph::actualNodeIds(scanInertiaVue(), 'page');

    expect($pages)->not->toContain('page:inertia::')
        ->and(array_filter($pages, static fn (string $id): bool => str_starts_with($id, 'page:inertia::Account/') && $id !== 'page:inertia::Account/Edit' && $id !== 'page:inertia::Account/Billing'))->toBe([])
        ->and(scanInertiaVue()->node('route:GET:/status'))->not->toBeNull();
});

it('runs only when inertia-laravel is a Composer dependency', function () {
    $extractor = new InertiaExtractor;

    expect($extractor->supports((new StackDetector)->detect(INERTIA_VUE_FIXTURE)))->toBeTrue()
        ->and($extractor->supports(new Stack(hasInertia: true, hasVue: true)))->toBeFalse()
        ->and($extractor->supports(new Stack))->toBeFalse();
});

it('is listed as an extractor of the scan only for an Inertia app', function () {
    $inertia = Scanner::staticOnly()->scan(INERTIA_VUE_FIXTURE)->metadata['extractors'];
    $plain = Scanner::staticOnly()->scan(__DIR__.'/../../Fixtures/apps/shop')->metadata['extractors'];

    expect($inertia)->toContain('InertiaExtractor')
        ->and($plain)->not->toContain('InertiaExtractor');
});
