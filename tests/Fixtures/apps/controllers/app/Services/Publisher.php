<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Facades\Http;

class Publisher
{
    public function __construct(private Gateway $gateway) {}

    public function publish(Post $post): void
    {
        $post->update(['published' => true]);
        $this->gateway->push($post);
        Http::withToken('t')->post(config('services.cms.url').'/posts');
        Http::baseUrl('https://search.example.com')->get('/ping');
        Http::get("https://cdn.example.com/purge/{$post->id}");
        Http::get($post->url);
    }
}
