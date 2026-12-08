<?php

namespace App\Providers;

use App\Models\Post;
use App\Policies\ArticleRules;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Post::class, ArticleRules::class);
        Gate::policy(\App\Models\Report::class, \App\Access\ReportRules::class);
    }
}
