<?php

namespace AbdullahDheir\Mapit\Doctor;

/** How much a problem matters. `high` fails `mapit:doctor` (ADR 0032). */
enum Severity: string
{
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    /** 0 is the most severe. */
    public function rank(): int
    {
        return match ($this) {
            self::High => 0,
            self::Medium => 1,
            self::Low => 2,
        };
    }

    public function atLeast(self $floor): bool
    {
        return $this->rank() <= $floor->rank();
    }
}
