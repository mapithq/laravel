<?php

namespace App\Jobs;

use App\Services\Crm;
use Illuminate\Contracts\Queue\ShouldQueue;

class SyncLeads implements ShouldQueue
{
    public function handle(Crm $crm): void
    {
        $crm->push();
    }
}
