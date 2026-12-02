<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $guarded = [];
    protected $casts = ['rating' => 'float', 'contains_spoilers' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }
    public function album() { return $this->belongsTo(Album::class); }
    public function likes() { return $this->belongsToMany(User::class, 'review_likes')->withTimestamps(); }
    public function comments() { return $this->morphMany(Comment::class, 'commentable'); }

    /** Distribuição de notas 0,5..5,0 => quantidade (chaves string para não truncar floats). */
    public static function distribution($query): array
    {
        $out = [];
        for ($i = 1; $i <= 10; $i++) $out[number_format($i / 2, 1, '.', '')] = 0;
        foreach ($query->selectRaw('rating, count(*) as c')->groupBy('rating')->get() as $row) {
            $key = number_format((float) $row->rating, 1, '.', '');
            if (isset($out[$key])) $out[$key] = (int) $row->c;
        }
        return $out;
    }

    public function isLikedBy(?User $user): bool
    {
        return $user && ($this->relationLoaded('likes') ? $this->likes->contains('id', $user->id) : $this->likes()->whereKey($user->id)->exists());
    }
}
