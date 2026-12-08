<?php

namespace App\Policies;

class BillingRules
{
    public function pay(): bool
    {
        return true;
    }
}
