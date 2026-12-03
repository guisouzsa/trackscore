<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    protected $guarded = [];

    public function user() { return $this->belongsTo(User::class); }
    public function commentable() { return $this->morphTo(); }
    public function parent() { return $this->belongsTo(self::class, 'parent_id'); }
    public function likes() { return $this->belongsToMany(User::class, 'comment_likes')->withTimestamps(); }
    public function replies() { return $this->hasMany(self::class, 'parent_id')->oldest(); }
}
