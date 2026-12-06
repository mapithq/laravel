<?php

namespace AbdullahDheir\Mapit\Graph;

enum Confidence: string
{
    case Certain = 'certain';
    case Inferred = 'inferred';

    /** `certain` if either side is certain (schema merge rule 5). */
    public static function strongest(self $a, self $b): self
    {
        return $a === self::Certain || $b === self::Certain ? self::Certain : self::Inferred;
    }
}
