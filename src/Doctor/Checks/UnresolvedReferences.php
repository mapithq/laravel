<?php

namespace AbdullahDheir\Mapit\Doctor\Checks;

use AbdullahDheir\Mapit\Doctor\GraphIndex;
use AbdullahDheir\Mapit\Doctor\Problem;
use AbdullahDheir\Mapit\Doctor\Severity;
use AbdullahDheir\Mapit\Graph\EdgeType;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Resolve\UnresolvedReference;

/**
 * `metadata.unresolved` in plain words. A route name used by a link or form is
 * left out: BrokenLinks reports it as high.
 */
final class UnresolvedReferences implements Check
{
    public const CODE = 'unresolved';

    public function run(GraphIndex $index): iterable
    {
        foreach ($index->unresolved as $entry) {
            $target = is_array($entry['target'] ?? null) ? $entry['target'] : null;
            $kind = (string) ($entry['kind'] ?? '');
            $id = (string) ($entry['id'] ?? '');
            if ($this->reportedAsBrokenLink($index, $id, $target)) {
                continue;
            }
            [$severity, $message, $fix] = $this->describe($kind, $id, $target, $entry['missing'] ?? null);
            $sites = is_array($entry['evidence'] ?? null) ? $entry['evidence'] : [];
            [$file, $line] = $this->site($sites[0] ?? null);
            $more = count($sites) > 1 ? ' Used in '.count($sites).' places.' : '';

            yield new Problem(self::CODE, $severity, $message.$more, $file, $line, $fix, $kind === UnresolvedReference::DANGLING_EDGE ? null : $id);
        }
    }

    /** @param  array<string, mixed>|null  $target */
    private function reportedAsBrokenLink(GraphIndex $index, string $id, ?array $target): bool
    {
        if (($target['by'] ?? null) !== 'name' || BrokenLinks::isDynamic((string) ($target['value'] ?? ''))) {
            return false;
        }
        foreach ($index->incoming($id, EdgeType::NavigatesTo, EdgeType::SubmitsTo) as $edge) {
            if ($index->graph->node($edge->from)?->type === NodeType::UiElement) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>|null  $target
     * @return array{Severity, string, string}
     */
    private function describe(string $kind, string $id, ?array $target, mixed $missing): array
    {
        $value = (string) ($target['value'] ?? '');
        $method = isset($target['method']) ? " ({$target['method']})" : '';

        return match (true) {
            $kind === UnresolvedReference::DANGLING_EDGE => [Severity::Low, 'A link to '.(is_string($missing) ? $missing : $id).' was dropped: its target does not exist.', 'Usually a class that was renamed or removed; check the code at this line.'],
            ($target['by'] ?? null) === 'view' => [Severity::Medium, "View \"{$value}\" was not found: rendering it throws InvalidArgumentException.", 'Create resources/views/'.str_replace('.', '/', $value).'.blade.php, or fix the view name.'],
            ($target['by'] ?? null) === 'action' => [Severity::Medium, "No route uses {$value}.", 'Add a route for this action, or fix the action name.'],
            ($target['by'] ?? null) === 'uri' => [Severity::Low, 'No route for '.(($target['method'] ?? 'GET').' '.$value).'.', 'If it is a static file or another app, ignore this; otherwise add the route or use route() with its name.'],
            BrokenLinks::isDynamic($value) => [Severity::Low, "A route name built at run time{$method} cannot be checked statically.", 'Nothing to do if the name is always valid; a literal route() name lets Mapit check it.'],
            ($target['by'] ?? null) === 'name' => [Severity::Medium, "route('{$value}'){$method} has no route with this name: it throws when this line runs.", "Define a route named '{$value}', or fix the name."],
            default => [Severity::Low, "{$kind}: {$id} could not be resolved.", 'Check the code at this line.'],
        };
    }

    /** @return array{string|null, int|null} from `file:line` */
    private function site(mixed $site): array
    {
        if (! is_string($site) || ! preg_match('/^(.*):(\d+)$/', $site, $m)) {
            return [null, null];
        }

        return [$m[1], (int) $m[2]];
    }
}
