<?php

namespace App\Policies;

abstract class BasePolicy
{
    public function before(): ?bool
    {
        return null;
    }

    public function viewAny(): bool
    {
        return true;
    }
}
