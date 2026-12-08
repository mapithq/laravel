<?php

namespace App\Policies;

class CommentPolicy
{
    public function viewAny($user): bool { return true; }

    public function create($user): bool { return true; }
}
