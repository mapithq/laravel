<?php

/**
 * Writes docs/reference/*.json from the code, for the docs site (ADR 0020).
 * Reads enums and the command signatures only: no app is booted.
 * Usage: composer docs:reference   (or: php bin/docs-reference.php [directory])
 */

use AbdullahDheir\Mapit\Commands\DoctorCommand;
use AbdullahDheir\Mapit\Commands\ImpactCommand;
use AbdullahDheir\Mapit\Commands\ScanCommand;
use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\NodeType;
use Illuminate\Console\Parser;

require dirname(__DIR__).DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'autoload.php';

$directory = $argv[1] ?? dirname(__DIR__).DIRECTORY_SEPARATOR.'docs'.DIRECTORY_SEPARATOR.'reference';

$describe = function (string $class): array {
    $command = (new ReflectionClass($class))->getDefaultProperties();
    [$name, $arguments, $options] = Parser::parse($command['signature']);

    return [
        'name' => $name,
        'description' => $command['description'],
        'arguments' => array_map(fn ($argument) => [
            'name' => $argument->getName(),
            'description' => $argument->getDescription(),
            'required' => $argument->isRequired(),
        ], $arguments),
        'options' => array_map(fn ($option) => [
            'name' => $option->getName(),
            'description' => $option->getDescription(),
            'takes_value' => $option->acceptValue(),
            'default' => $option->acceptValue() ? $option->getDefault() : null,
        ], $options),
    ];
};

$values = fn (array $cases): array => array_map(fn ($case) => $case->value, $cases);

$files = [
    'node-types' => array_map(fn (NodeType $type) => [
        'type' => $type->value,
        'id_prefix' => $type->prefix(),
        'class_keyed' => $type->isClassKeyed(),
    ], NodeType::cases()),
    'edge-types' => array_map(fn (EdgeType $type) => [
        'type' => $type->value,
        'from' => $values($type->allowedFrom()),
        'to' => $values($type->allowedTo()),
    ], EdgeType::cases()),
    'confidence' => $values(Confidence::cases()),
    'cli' => [$describe(ScanCommand::class), $describe(DoctorCommand::class), $describe(ImpactCommand::class)],
    'schema' => ['schema_version' => Graph::SCHEMA_VERSION],
];

if (! is_dir($directory) && ! mkdir($directory, 0777, true) && ! is_dir($directory)) {
    fwrite(STDERR, "Could not create {$directory}".PHP_EOL);
    exit(1);
}

foreach ($files as $file => $data) {
    $path = $directory.DIRECTORY_SEPARATOR.$file.'.json';
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";

    if (file_put_contents($path, $json) === false) {
        fwrite(STDERR, "Could not write {$path}".PHP_EOL);
        exit(1);
    }
}

echo 'Wrote '.count($files)." files to {$directory}".PHP_EOL;
