<?php

namespace App\Services;

use App\Models\Post;

class Delta
{
    public function run(): void
    {
        Post::truncate();
    }
}
