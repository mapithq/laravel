<?php

use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Output\JsonWriter;

function tmpPath(string $name = 'graph.json'): string
{
    $dir = sys_get_temp_dir().'/mapit-'.bin2hex(random_bytes(6));

    return $dir.'/nested/'.$name;
}

function sampleGraph(bool $reverse = false): Graph
{
    $nodes = [
        makeNode('route:GET|POST:/login', NodeType::Route, 'routes/web.php', 3, 'GET|POST /login', ['zeta' => 1, 'alpha' => ['b' => 1, 'a' => 2]]),
        makeNode('middleware:auth', NodeType::Middleware, null, null, 'auth'),
        makeNode('page:café', NodeType::Page, 'resources/views/café.blade.php', 1, 'café'),
    ];
    $edges = [
        makeEdge('route:GET|POST:/login', 'middleware:auth', EdgeType::ProtectedBy, ['position' => 0, 'parameters' => ['z', 'a']]),
    ];

    $g = new Graph;
    foreach ($reverse ? array_reverse($nodes) : $nodes as $n) {
        $g->addNode($n);
    }
    foreach ($edges as $e) {
        $g->addEdge($e);
    }

    return $g;
}

it('writes pretty json with 2 spaces, unescaped slashes and unicode, and a trailing newline', function () {
    $path = tmpPath();
    (new JsonWriter)->write(sampleGraph(), $path);
    $raw = file_get_contents($path);

    expect($raw)->toEndWith("}\n")
        ->and($raw)->toContain("\n  \"edges\": [")
        ->and($raw)->toContain('/login')
        ->and($raw)->not->toContain('\\/')
        ->and($raw)->toContain('café')
        ->and($raw)->not->toContain('\\u00e9');
});

it('sorts object keys but keeps list order', function () {
    $path = tmpPath();
    (new JsonWriter)->write(sampleGraph(), $path);
    $data = json_decode(file_get_contents($path), true);

    expect(array_keys($data))->toBe(['edges', 'metadata', 'nodes', 'schema_version'])
        ->and(array_keys($data['nodes'][0]))->toBe(['confidence', 'evidence', 'file', 'id', 'label', 'line', 'meta', 'type'])
        ->and($data['edges'][0]['meta']['parameters'])->toBe(['z', 'a']);

    $route = collect_node($data, 'route:GET|POST:/login');
    expect(array_keys($route['meta']))->toBe(['alpha', 'zeta'])
        ->and(array_keys($route['meta']['alpha']))->toBe(['a', 'b']);
});

function collect_node(array $data, string $id): array
{
    foreach ($data['nodes'] as $n) {
        if ($n['id'] === $id) {
            return $n;
        }
    }
    throw new RuntimeException("missing $id");
}

it('encodes empty meta as an object', function () {
    $path = tmpPath();
    (new JsonWriter)->write(sampleGraph(), $path);

    expect(file_get_contents($path))->toContain('"meta": {}');
});

it('emits the schema version and graph-derived stats merged over caller metadata', function () {
    $path = tmpPath();
    (new JsonWriter)->write(sampleGraph(), $path, [
        'app_name' => 'shop',
        'extractors' => ['RouteExtractor', 'BladeExtractor'],
        'stats' => ['files_scanned' => 11, 'nodes' => 999],
    ]);
    $data = json_decode(file_get_contents($path), true);

    expect($data['schema_version'])->toBe(1)
        ->and($data['metadata']['extractors'])->toBe(['BladeExtractor', 'RouteExtractor'])
        ->and($data['metadata']['stats']['files_scanned'])->toBe(11)
        ->and($data['metadata']['stats']['nodes'])->toBe(3)
        ->and($data['metadata']['stats']['edges'])->toBe(1);
});

it('creates missing directories', function () {
    $path = tmpPath();

    expect(is_dir(dirname($path)))->toBeFalse();
    (new JsonWriter)->write(sampleGraph(), $path);
    expect(is_file($path))->toBeTrue();
});

it('is byte-identical for the same graph built in a different order', function () {
    $a = tmpPath();
    $b = tmpPath();
    (new JsonWriter)->write(sampleGraph(), $a);
    (new JsonWriter)->write(sampleGraph(reverse: true), $b);

    expect(file_get_contents($a))->toBe(file_get_contents($b));
});

it('round-trips: write, read back, write again gives the same bytes', function () {
    $first = tmpPath();
    $second = tmpPath();
    (new JsonWriter)->write(sampleGraph(), $first);

    $data = json_decode(file_get_contents($first), true);
    $graph = Graph::fromArray($data);
    (new JsonWriter)->write($graph, $second, $data['metadata']);

    expect(file_get_contents($second))->toBe(file_get_contents($first))
        ->and($graph->nodes())->toEqual(sampleGraph()->nodes())
        ->and($graph->edges())->toEqual(sampleGraph()->edges());
});

it('reproduces the schema document example byte for byte', function () {
    $doc = str_replace("\r\n", "\n", file_get_contents(__DIR__.'/../../../docs/graph-schema.md'));
    expect(preg_match('/## 12\. Example.*?```json\n(.*?)\n```/s', $doc, $m))->toBe(1);
    $example = $m[1]."\n";

    $data = json_decode($example, true, flags: JSON_THROW_ON_ERROR);
    $path = tmpPath();
    (new JsonWriter)->write(Graph::fromArray($data), $path, $data['metadata']);

    expect(file_get_contents($path))->toBe($example);
});
