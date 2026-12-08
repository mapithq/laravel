<?php

namespace App\Services;

use App\Contracts\Gateway;

abstract class AbstractGateway implements Gateway
{
    public function charge(): void
    {
    }
}
