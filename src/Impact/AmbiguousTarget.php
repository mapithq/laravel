<?php

namespace AbdullahDheir\Mapit\Impact;

/** A short class name that more than one class has. Never guess which was meant. */
final class AmbiguousTarget extends \RuntimeException
{
    /** @param  list<string>  $candidates  fully qualified class names */
    public function __construct(public readonly array $candidates)
    {
        parent::__construct('More than one class has this name: '.implode(', ', $candidates));
    }
}
