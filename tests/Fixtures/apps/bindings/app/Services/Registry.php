<?php

namespace App\Services;

use App\Contracts\Gateway;

class Registry
{
    private array $gateways = [];

    public function get(string $key): Gateway
    {
        return $this->gateways[$key];
    }
}
