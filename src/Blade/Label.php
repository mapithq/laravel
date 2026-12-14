<?php

namespace Mapit\Blade;

/** What a person would call an element, and what is known about where the text comes from. */
final readonly class Label
{
    /** @param  array<string, mixed>  $meta  `label_call` and the like, when the text is a translation key */
    public function __construct(public string $text, public array $meta = []) {}

    public function isEmpty(): bool
    {
        return $this->text === '';
    }
}
