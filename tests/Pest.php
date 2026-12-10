<?php

use Mapit\Graph\Confidence;
use Mapit\Graph\Edge;
use Mapit\Graph\EdgeType;
use Mapit\Graph\Evidence;
use Mapit\Graph\Node;
use Mapit\Graph\NodeType;
use Mapit\Tests\TestCase;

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
