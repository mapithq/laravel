<?php

namespace App\Services;

use App\Contracts\Clock;

class SystemClock implements Clock
{
    public function now(): void
    {
    }
}
