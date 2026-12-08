<?php

namespace AbdullahDheir\Mapit\Filament;

use PhpParser\Node\FunctionLike;

/** One action as its definition chain states it. */
final readonly class FilamentAction
{
    /** @param  list<string>  $fields  names of the fields its modal asks for */
    public function __construct(
        public string $name,
        /** Short class name: `Action`, `DeleteBulkAction`, ... */
        public string $type,
        /** `header`, `record`, `bulk` or `toolbar`. */
        public string $group,
        public ?string $label,
        public ?string $ability,
        /** The `->action()` closure, or the component method it names. */
        public FunctionLike|string|null $handler,
        public array $fields,
        /** The class the definition is written in, which is what `$this` is inside it. */
        public string $class,
        public string $file,
        public int $line,
    ) {}
}
