<?php

namespace App\Models;

use App\Models\Concerns\HasComments;

class Post extends BaseModel
{
    use HasComments;

    public function author()
    {
        return $this->belongsTo(User::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'post_tag', 'post_id')->withTimestamps();
    }

    public function labels()
    {
        return $this->morphToMany(Label::class, 'labelable');
    }

    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id')->latest();
    }

    public function dynamic()
    {
        return $this->hasMany($this->relatedClass());
    }

    public function scopePublished($query)
    {
        return $query->where('published', true);
    }
}
