<?php

namespace App\Http\Controllers;

use App\Jobs\SyncLeads;
use App\Services\Billing;
use App\Services\Crm;
use App\Services\Files;

class LeadController
{
    public function store(Crm $crm, Billing $billing, Files $files)
    {
        $crm->push();
        $billing->charge();
        $files->save();
        SyncLeads::dispatch();
    }

    public function index(Crm $crm)
    {
        $crm->pull();
    }
}
