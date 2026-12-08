<?php

namespace App\Providers;

use App\Models\Invoice;
use App\Policies\BillingRules;

class AuthServiceProvider
{
    protected $policies = [
        Invoice::class => BillingRules::class,
    ];
}
