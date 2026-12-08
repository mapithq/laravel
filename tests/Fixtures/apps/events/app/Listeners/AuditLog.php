<?php

namespace App\Listeners;

use App\Services\Auditor;

class AuditLog
{
    public function __construct(private Auditor $auditor) {}

    public function record($event): void
    {
        $this->auditor->log();
    }
}
