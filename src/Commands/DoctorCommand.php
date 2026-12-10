<?php

namespace AbdullahDheir\Mapit\Commands;

use AbdullahDheir\Mapit\Doctor\Doctor;
use AbdullahDheir\Mapit\Doctor\Severity;
use AbdullahDheir\Mapit\Scanner;
use Illuminate\Console\Command;

/**
 * Scans the app and lists likely mistakes (ADR 0032). Writes nothing. Exits 1 when
 * a problem is high severity, so it can fail a CI job.
 */
class DoctorCommand extends Command
{
    /** @var string */
    protected $signature = 'mapit:doctor
        {--json : Print the problems as JSON}
        {--severity=low : Lowest severity to list: high, medium or low (the exit code always counts high ones)}';

    /** @var string */
    protected $description = 'Find broken links, unprotected routes, dead code and schema gaps in this Laravel app';

    public function handle(Scanner $scanner): int
    {
        $floor = Severity::tryFrom(strtolower((string) $this->option('severity')));
        if ($floor === null) {
            $this->components->error('--severity must be high, medium or low.');

            return self::INVALID;
        }

        $name = config('app.name');
        $result = $scanner->scan($this->laravel->basePath(), is_string($name) ? $name : null);
        $problems = $result->metadata['problems'];
        $counts = Doctor::counts($problems);
        $listed = array_values(array_filter($problems, static fn (array $p): bool => Severity::from($p['severity'])->atLeast($floor)));
        $status = $counts['high'] > 0 ? self::FAILURE : self::SUCCESS;

        if ($this->option('json')) {
            $this->line(json_encode(['counts' => $counts, 'problems' => $listed], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            return $status;
        }

        $this->newLine();
        foreach ($listed as $problem) {
            $this->problem($problem);
        }

        $summary = "{$counts['high']} high, {$counts['medium']} medium, {$counts['low']} low";
        if ($problems === []) {
            $this->components->info('No problems found.');
        } elseif ($status === self::FAILURE) {
            $this->components->error("{$summary}. High severity problems fail this command.");
        } else {
            $this->components->warn("{$summary}. Nothing high severity.");
        }
        if (count($listed) < count($problems)) {
            $this->line('  '.(count($problems) - count($listed)).' below --severity='.$floor->value.' not listed.');
        }

        return $status;
    }

    /** @param  array<string, mixed>  $problem */
    private function problem(array $problem): void
    {
        $style = match ($problem['severity']) {
            'high' => 'fg=white;bg=red;options=bold',
            'medium' => 'fg=black;bg=yellow',
            default => 'fg=black;bg=gray',
        };
        $where = isset($problem['file']) ? $problem['file'].(isset($problem['line']) ? ':'.$problem['line'] : '') : '';

        $this->line(sprintf('  <%s> %s </> <fg=gray>%s</> %s', $style, strtoupper($problem['severity']), $problem['code'], $where));
        $this->line('    '.$problem['message']);
        $this->line('    <fg=gray>Fix:</> '.$problem['fix']);
        $this->newLine();
    }
}
