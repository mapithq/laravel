<?php

namespace AbdullahDheir\Mapit\Routes;

/** One middleware applied to a route, with the line that applies it. */
final readonly class MiddlewareUse
{
    /** Names Laravel always registers as middleware groups. */
    private const KNOWN_GROUPS = ['web', 'api'];

    /**
     * @param  list<string>  $parameters
     */
    public function __construct(
        /** Node id: `middleware:auth`, `middleware:group:web`, `middleware:<FQCN>`. */
        public string $id,
        public array $parameters,
        public string $file,
        public int $line,
        public string $snippet,
        public bool $inferred = false,
    ) {}

    /** Builds a use from `auth`, `can:update,post`, `web` or a FQCN. */
    public static function fromName(string $name, string $file, int $line, string $snippet, bool $inferred = false): self
    {
        $name = ltrim($name, '\\');
        [$base, $params] = array_pad(explode(':', $name, 2), 2, null);
        $parameters = $params === null || $params === '' ? [] : explode(',', $params);

        return new self(self::idFor($base), $parameters, $file, $line, $snippet, $inferred);
    }

    public static function group(string $name, string $file, int $line, string $snippet, bool $inferred = false): self
    {
        return new self("middleware:group:{$name}", [], $file, $line, $snippet, $inferred);
    }

    public static function idFor(string $name, bool $isGroup = false): string
    {
        return $isGroup || in_array($name, self::KNOWN_GROUPS, true)
            ? "middleware:group:{$name}"
            : "middleware:{$name}";
    }
}
