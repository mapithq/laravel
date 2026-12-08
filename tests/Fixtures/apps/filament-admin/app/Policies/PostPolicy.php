<?php

namespace App\Policies;

class PostPolicy
{
    public function viewAny($user): bool { return true; }

    public function view($user, $post): bool { return true; }

    public function create($user): bool { return true; }

    public function update($user, $post): bool { return true; }

    public function delete($user, $post): bool { return true; }

    public function publish($user, $post): bool { return true; }
}
