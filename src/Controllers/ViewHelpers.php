<?php

namespace Mapit\Controllers;

use Mapit\Support\AppFunctions;
use Mapit\Support\NameWrapper;
use Mapit\Support\NameWrapperReader;
use Mapit\Support\ProjectFiles;

/**
 * The app's own wrappers around `view()`: `function shopView($name, ...) { return view('panel.' . $name, ...); }`.
 * A call with a literal name is a render of that view (ADR 0037). A function that does anything
 * else with the name (a condition, a second statement) is not a wrapper.
 */
final class ViewHelpers
{
    /** @var array<string, NameWrapper|false> */
    private array $wrappers = [];

    private function __construct(private readonly AppFunctions $functions) {}

    public static function of(ProjectFiles $files): self
    {
        return new self(AppFunctions::of($files));
    }

    public function find(string $function): ?NameWrapper
    {
        $key = strtolower($function);
        if ($key === 'view') {
            return null;
        }
        if (! isset($this->wrappers[$key])) {
            $declaration = $this->functions->find($function);
            $this->wrappers[$key] = $declaration === null ? false : (NameWrapperReader::read($this->functions, $declaration, 'view') ?? false);
        }

        return $this->wrappers[$key] ?: null;
    }
}
