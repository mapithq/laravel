<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Label extends Model
{
    public function getTable()
    {
        return config('labels.table');
    }

    public function posts()
    {
        return $this->morphedByMany(Post::class, 'labelable', 'labelables');
    }
}
