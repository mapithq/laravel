<?php

namespace Mapit\Support;

/**
 * An app function that builds a view name or a route name from its first parameter and
 * hands it to `view()` or `route()`: `shopView('orders.index')` is `view('panel.orders.index')`.
 * Read by `NameWrapperReader`; docs/decisions/0037.
 */
final readonly class NameWrapper
{
    public function __construct(
        /** The function as declared. */
        public string $function,
        /** `view` or `route`: the Laravel function it ends in. */
        public string $sink,
        /** Written before the first parameter, `panel.` for `'panel.' . $name`; empty when none. */
        public string $prefix,
        /** `Str::startsWith($name, P) ? str_replace(P, R, $name) : $name`, before the prefix is added. */
        public ?string $strips,
        public ?string $replaces,
        /** `Route::has($name) ? route($name) : ''`: the link is empty when the route is missing. */
        public bool $guarded,
        /** One `return view('<literal>' . $name, ...)` and nothing else: the one shape that is `certain`. */
        public bool $plain,
        /** The position of the parameter handed on as the route parameters, when the function has one. */
        public ?int $paramsIndex,
        public string $file,
        public int $line,
        /** The function has the shape of a wrapper, but something before the name (a call, a property) is not a literal. */
        public bool $prefixUnreadable = false,
    ) {}

    /** The name the function builds for a literal argument; null when it cannot be told, or when it is dead (see `deadName()`). */
    public function name(string $argument): ?string
    {
        $name = $this->built($argument);

        // A strip step that puts a space in the name (`str_replace('p.', ' ', ...)`) builds `p. orders.show`. The name is
        // computable, but a route name is looked up exactly and none has a space: a dead link in the app. No edge is drawn.
        return $name === null || preg_match('/\s/', $name) ? null : $name;
    }

    /** The name as built when it has whitespace, so no route can have it (docs/decisions/0037); null otherwise. */
    public function deadName(string $argument): ?string
    {
        $name = $this->built($argument);

        return $name !== null && preg_match('/\s/', $name) ? $name : null;
    }

    private function built(string $argument): ?string
    {
        if ($argument === '' || $this->prefixUnreadable) {
            return null;
        }
        $value = $argument;
        if ($this->strips !== null && str_starts_with($value, $this->strips)) {
            $value = str_replace($this->strips, (string) $this->replaces, $value);
        }
        $name = $this->prefix.$value;

        return $name === '' ? null : $name;
    }
}
