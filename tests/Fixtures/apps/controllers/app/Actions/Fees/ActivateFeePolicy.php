<?php

namespace App\Actions\Fees;

use App\Services\Gateway;

class ActivateFeePolicy
{
    public function __construct(private Gateway $gateway) {}

    public function handle(): void
    {
        $this->gateway->push(null);
    }
}
