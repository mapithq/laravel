<?php

namespace AbdullahDheir\Mapit\Doctor\Checks;

use AbdullahDheir\Mapit\Doctor\GraphIndex;
use AbdullahDheir\Mapit\Doctor\Problem;
use AbdullahDheir\Mapit\Doctor\Severity;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\NodeType;
use Illuminate\Support\Str;

/**
 * A migrated table no model maps to. Framework and common package tables, and
 * pivot tables (named by a relation, the `belongsToMany` naming rule, or holding
 * two foreign keys), are expected to have none.
 */
final class TablesWithoutModels implements Check
{
    public const CODE = 'table_without_model';

    private const EXPECTED = [
        'migrations', 'password_reset_tokens', 'password_resets', 'sessions', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs', 'notifications', 'personal_access_tokens',
        'roles', 'permissions', 'model_has_roles', 'model_has_permissions', 'role_has_permissions',
        'media', 'activity_log', 'telescope_entries', 'telescope_entries_tags', 'telescope_monitoring',
        'pulse_values', 'pulse_entries', 'pulse_aggregates', 'oauth_access_tokens', 'oauth_auth_codes',
        'oauth_clients', 'oauth_personal_access_clients', 'oauth_refresh_tokens', 'oauth_device_codes',
        'subscriptions', 'subscription_items', 'webhook_calls', 'health_check_result_history_items',
    ];

    public function run(GraphIndex $index): iterable
    {
        $pivots = $this->pivots($index);
        foreach ($index->nodes(NodeType::Table) as $table) {
            $name = $table->label;
            $keys = is_array($table->meta['foreign_keys'] ?? null) ? $table->meta['foreign_keys'] : [];
            if ($table->file === null || in_array($name, self::EXPECTED, true) || isset($pivots[$name]) || count($keys) >= 2) {
                continue;
            }
            if ($index->incoming($table->id, EdgeType::MapsToTable) !== []) {
                continue;
            }

            yield new Problem(
                self::CODE, Severity::Low,
                "Table \"{$name}\" is created by a migration, but no model uses it.",
                $table->file, $table->line,
                'If the app reads it through DB::table() or a package, leave it. Otherwise add a model (`php artisan make:model '.Str::studly(Str::singular($name)).'`) or drop the table.',
                $table->id,
            );
        }
    }

    /** @return array<string, true> */
    private function pivots(GraphIndex $index): array
    {
        $pivots = [];
        foreach ($index->nodes(NodeType::Model) as $model) {
            foreach ($index->outgoing($model->id, EdgeType::RelatesTo) as $edge) {
                $named = $edge->meta['pivot_table'] ?? null;
                if (is_string($named)) {
                    $pivots[$named] = true;
                } elseif (in_array($edge->meta['relation'] ?? null, ['belongsToMany', 'morphToMany', 'morphedByMany'], true)) {
                    $pair = [Str::snake(class_basename($edge->from)), Str::snake(class_basename($edge->to))];
                    sort($pair, SORT_STRING);
                    $pivots[implode('_', $pair)] = true;
                }
            }
        }

        return $pivots;
    }
}
