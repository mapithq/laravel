<?php

namespace App\Services;

use Stripe\StripeClient;

class StripeFactory
{
    public function make(): StripeClient
    {
        return new StripeClient('x');
    }
}
