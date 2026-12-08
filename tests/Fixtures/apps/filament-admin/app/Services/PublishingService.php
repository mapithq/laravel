<?php

namespace App\Services;

use App\Models\Post;

class PublishingService
{
    public function publish(Post $post): void
    {
        $post->update(['published' => true]);
    }

    public function revise(Post $post, array $data): Post
    {
        $post->update($data);

        return $post;
    }
}
