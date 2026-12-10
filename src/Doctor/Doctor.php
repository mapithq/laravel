<?php

namespace AbdullahDheir\Mapit\Doctor;

use AbdullahDheir\Mapit\Doctor\Checks\BrokenLinks;
use AbdullahDheir\Mapit\Doctor\Checks\Check;
use AbdullahDheir\Mapit\Doctor\Checks\MissingAuth;
use AbdullahDheir\Mapit\Doctor\Checks\MissingCsrf;
use AbdullahDheir\Mapit\Doctor\Checks\ModelsWithoutMigrations;
use AbdullahDheir\Mapit\Doctor\Checks\OrphanedRoutes;
use AbdullahDheir\Mapit\Doctor\Checks\TablesWithoutModels;
use AbdullahDheir\Mapit\Doctor\Checks\UnresolvedReferences;
use AbdullahDheir\Mapit\Doctor\Checks\UnroutedActions;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;

/**
 * Reads the resolved graph for likely mistakes (ADR 0032). Runs after the
 * resolver, never changes the graph, and is deterministic.
 */
final class Doctor
{
    /** @var list<Check> */
    private array $checks;

    /** @param  list<Check>|null  $checks */
    public function __construct(?array $checks = null)
    {
        $this->checks = $checks ?? [
            new BrokenLinks,
            new MissingCsrf,
            new MissingAuth,
            new OrphanedRoutes,
            new UnroutedActions,
            new ModelsWithoutMigrations,
            new TablesWithoutModels,
            new UnresolvedReferences,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $unresolved  `metadata.unresolved`
     * @return list<Problem> most severe first
     */
    public function diagnose(Graph $graph, array $unresolved = [], ?ProjectFiles $files = null): array
    {
        $index = new GraphIndex($graph, $unresolved, $files);
        $problems = [];
        foreach ($this->checks as $check) {
            foreach ($check->run($index) as $problem) {
                $problems[] = $problem;
            }
        }
        usort($problems, Problem::compare(...));

        return $problems;
    }

    /**
     * @param  list<array<string, mixed>>  $problems  `metadata.problems`
     * @return array{high: int, medium: int, low: int}
     */
    public static function counts(array $problems): array
    {
        $counts = ['high' => 0, 'medium' => 0, 'low' => 0];
        foreach ($problems as $problem) {
            $counts[$problem['severity']]++;
        }

        return $counts;
    }
}
