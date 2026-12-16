<?php

namespace Mapit\Routes;

/** What one `--host` child process gave back: the routes it read, or why it could not. */
final readonly class HostRunResult
{
    /**
     * @param  list<RouteDefinition>  $routes
     * @param  string|null  $seenHost  what `request()->getHost()` said in the child
     */
    public function __construct(
        public array $routes = [],
        public ?string $seenHost = null,
        public ?string $error = null,
        /** The child's exit code when it failed. */
        public int $exitCode = 0,
    ) {}
}
