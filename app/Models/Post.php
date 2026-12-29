<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable('title', 'body')]
class Post extends Model
{
    /** @use HasFactory<\Database\Factories\PostFactory> */
    use HasFactory;

    // N->1
    // egy objektumot ad vissza
    public function user():BelongsTo {
        return $this->belongsTo(User::class);
    }

    // 1->N
    public function comments() {
        return $this->hasMany(Comment::class);
    }


    // N-M
    public function commenters() {
        return $this->belongsToMany(User::class,'comments')
            ->using(Comment::class)
            ->withPivot('id', 'body')
            ->withTimestamps();
    }
}
