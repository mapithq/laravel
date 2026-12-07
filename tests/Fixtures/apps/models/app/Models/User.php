<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email'];

    protected $casts = ['email_verified_at' => 'datetime', 'is_admin' => 'boolean'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'status' => Status::class];
    }

    public function writtenPosts()
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function editedPosts()
    {
        return $this->hasMany(Post::class, 'editor_id');
    }

    public function profile()
    {
        return $this->hasOne(Profile::class);
    }
}
