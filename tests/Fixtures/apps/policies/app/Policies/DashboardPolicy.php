<?php

namespace App\Policies;

class DashboardPolicy
{
    public function view(): bool
    {
        return true;
    }
}
