<?php

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Edge;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Evidence;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

function ev(string $file = 'app/A.php', int $line = 1, string $extractor = 'ModelExtractor', string $snippet = 'x'): Evidence
{
    return new Evidence($file, $line, $extractor, $snippet);
}

function makeNode(
    string $id,
    NodeType $type,
    ?string $file = 'app/A.php',
    ?int $line = 1,
    string $label = 'A',
    array $meta = [],
    Confidence $confidence = Confidence::Certain,
    ?array $evidence = null,
): Node {
    return new Node($id, $type, $label, $file, $line, $meta, $confidence, $evidence ?? [ev()]);
}

function makeEdge(
    string $from,
    string $to,
    EdgeType $type,
    array $meta = [],
    Confidence $confidence = Confidence::Certain,
    ?array $evidence = null,
): Edge {
    return new Edge($from, $to, $type, $confidence, $evidence ?? [ev()], $meta);
}
