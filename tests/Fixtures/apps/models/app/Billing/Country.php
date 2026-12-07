<?php

namespace App\Billing;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    public function posts()
    {
        return $this->hasManyThrough(Post::class, User::class, 'country_id');
    }
}
