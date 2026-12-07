<?php

namespace App\Policies;

class PostPolicy
{
    public function update(): bool
    {
        return true;
    }
}
