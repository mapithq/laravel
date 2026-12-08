<?php

namespace App\Contracts;

interface RefundingGateway extends Gateway
{
    public function refund(): void;
}
