<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $table = 'user_profiles';

    protected $fillable = self::FIELDS;

    const FIELDS = ['bio'];

    public function owner()
    {
        return $this->belongsTo(related: User::class);
    }
}
