<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $connection = 'content';

    protected $primaryKey = 'uuid';

    public function posts()
    {
        return $this->hasMany(Post::class);
    }
}
