<?php

namespace AbdullahDheir\Mapit\Doctor\Checks;

use AbdullahDheir\Mapit\Doctor\GraphIndex;
use AbdullahDheir\Mapit\Doctor\Problem;
use AbdullahDheir\Mapit\Doctor\Severity;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;

/**
 * A model whose table no migration creates. Skipped when the app has no migrations
 * at all (its schema lives elsewhere) and for models that compute their table.
 */
final class ModelsWithoutMigrations implements Check
{
    public const CODE = 'model_without_migration';

    public function run(GraphIndex $index): iterable
    {
        $migrated = array_filter($index->nodes(NodeType::Table), static fn (Node $t): bool => $t->file !== null);
        if ($migrated === []) {
            return;
        }

        foreach ($index->nodes(NodeType::Model) as $model) {
            if ($model->file === null) {
                continue;
            }
            foreach ($index->outgoing($model->id, EdgeType::MapsToTable) as $edge) {
                $table = $index->graph->node($edge->to);
                if ($table === null || $table->file !== null) {
                    continue;
                }

                yield new Problem(
                    self::CODE, Severity::Medium,
                    "Model {$model->label} uses table \"{$table->label}\", but no migration creates it.",
                    $model->file, $model->line,
                    "Create it with `php artisan make:migration create_{$table->label}_table`, or set \$table on the model to the right name.",
                    $model->id,
                );
            }
        }
    }
}
