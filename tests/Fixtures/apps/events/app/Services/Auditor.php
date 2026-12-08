<?php

namespace App\Services;

use App\Models\Invoice;

class Auditor
{
    public function log(): void
    {
        Invoice::query()->update([]);
    }
}
