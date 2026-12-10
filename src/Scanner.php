<?php

namespace AbdullahDheir\Mapit;

use AbdullahDheir\Mapit\Detect\StackDetector;
use AbdullahDheir\Mapit\Doctor\Doctor;
use AbdullahDheir\Mapit\Doctor\Problem;
use AbdullahDheir\Mapit\Extractors\BladeExtractor;
use AbdullahDheir\Mapit\Extractors\ControllerExtractor;
use AbdullahDheir\Mapit\Extractors\EventExtractor;
use AbdullahDheir\Mapit\Extractors\Extractor;
use AbdullahDheir\Mapit\Extractors\FilamentExtractor;
use AbdullahDheir\Mapit\Extractors\FormRequestExtractor;
use AbdullahDheir\Mapit\Extractors\InertiaExtractor;
use AbdullahDheir\Mapit\Extractors\JobExtractor;
use AbdullahDheir\Mapit\Extractors\MigrationExtractor;
use AbdullahDheir\Mapit\Extractors\ModelExtractor;
use AbdullahDheir\Mapit\Extractors\NotificationExtractor;
use AbdullahDheir\Mapit\Extractors\PolicyExtractor;
use AbdullahDheir\Mapit\Extractors\RouteExtractor;
use AbdullahDheir\Mapit\Extractors\ScheduleExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Resolve\ExternalUsage;
use AbdullahDheir\Mapit\Resolve\LabelTranslator;
use AbdullahDheir\Mapit\Resolve\Resolver;
use AbdullahDheir\Mapit\Resolve\UnresolvedReference;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Support\Translations;
use Composer\InstalledVersions;
use Illuminate\Contracts\Foundation\Application;

/** The whole pipeline: detect the stack, run the extractors in order, resolve names. Writes nothing. */
final class Scanner
{
    /** @param  list<Extractor>  $extractors  run in this order */
    public function __construct(
        private readonly array $extractors,
        private readonly StackDetector $detector = new StackDetector,
        private readonly Resolver $resolver = new Resolver,
    ) {}

    /** Routes come from the application's router when it can be read (ADR 0006). */
    public static function forApplication(Application $app): self
    {
        return new self([
            RouteExtractor::forApplication($app),
            ControllerExtractor::forApplication($app),
            new InertiaExtractor,
            new FormRequestExtractor,
            new ModelExtractor,
            new MigrationExtractor,
            new BladeExtractor,
            new PolicyExtractor,
            new FilamentExtractor,
            new EventExtractor,
            new JobExtractor,
            new NotificationExtractor,
            new ScheduleExtractor,
        ]);
    }

    /** Reads files only, for a project that is not the running application. */
    public static function staticOnly(): self
    {
        return new self([
            new RouteExtractor,
            new ControllerExtractor,
            new InertiaExtractor,
            new FormRequestExtractor,
            new ModelExtractor,
            new MigrationExtractor,
            new BladeExtractor,
            new PolicyExtractor,
            new FilamentExtractor,
            new EventExtractor,
            new JobExtractor,
            new NotificationExtractor,
            new ScheduleExtractor,
        ]);
    }

    public function scan(string $root, ?string $appName = null): ScanResult
    {
        $started = hrtime(true);
        $stack = $this->detector->detect($root);
        $files = ProjectFiles::for($root);

        $graph = new Graph;
        $ran = [];
        $mode = [];
        foreach ($this->extractors as $extractor) {
            if ($extractor->supports($stack)) {
                $extractor->extract($files, $graph);
                $ran[] = class_basename($extractor);
            }
            if ($extractor instanceof RouteExtractor) {
                $reason = $extractor->fallbackReason();
                $mode = $reason === null ? ['scan_mode' => 'runtime'] : ['scan_mode' => 'static', 'fallback_reason' => $reason];
            }
        }
        $resolved = $this->resolver->resolve($graph, $files);
        $labelled = (new LabelTranslator)->apply($resolved->graph, Translations::for($files));
        (new ExternalUsage)->apply($labelled, $files);
        sort($ran, SORT_STRING);
        $unresolved = array_map(static fn (UnresolvedReference $u): array => $u->toArray(), $resolved->unresolved);
        $problems = (new Doctor)->diagnose($labelled, $unresolved, $files);

        return new ScanResult($labelled, [
            'app_name' => $appName !== null && $appName !== '' ? $appName : basename($files->root()),
            'laravel_version' => $stack->laravelVersion ?? 'unknown',
            'php_version' => PHP_VERSION,
            'mapit_version' => $this->version(),
            'scanned_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'extractors' => $ran,
            ...$mode,
            'stats' => [
                'duration_ms' => intdiv(hrtime(true) - $started, 1_000_000),
                'files_from_cache' => 0,
                'files_scanned' => count($files->all()),
            ],
            'unresolved' => $unresolved,
            'problems' => array_map(static fn (Problem $p): array => $p->toArray(), $problems),
        ]);
    }

    private function version(): string
    {
        $package = 'mapithq/laravel';

        return InstalledVersions::isInstalled($package) ? (InstalledVersions::getPrettyVersion($package) ?? 'dev') : 'dev';
    }
}
