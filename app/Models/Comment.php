<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class Comment extends Pivot
{
    /** @use HasFactory<\Database\Factories\CommentFactory> */
    use HasFactory;

    protected $table = "comments";
    public $incrementing = true; // primaary key, autoinc.

    // N->1
    // User
    public function user() {
        return $this->belongsTo(User::class);
    }

    // N->1
    public function post() {
        return $this->belongsTo(Post::class);
    }

}
