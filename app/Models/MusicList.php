<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MusicList extends Model
{
    protected $table = 'music_lists';
    protected $guarded = [];
    protected $casts = ['is_public' => 'boolean'];

    public function user() { return $this->belongsTo(User::class); }
    public function albums() { return $this->belongsToMany(Album::class, 'album_music_list')->withPivot(['position', 'note'])->orderBy('album_music_list.position'); }
    public function tracks() { return $this->belongsToMany(Track::class, 'track_music_list')->withPivot(['position', 'note'])->orderBy('track_music_list.position'); }
    public function likes() { return $this->belongsToMany(User::class, 'music_list_likes')->withTimestamps(); }
    public function comments() { return $this->morphMany(Comment::class, 'commentable'); }

    public function url(): string { return route('lists.show', [$this->user->username, $this->slug]); }

    public function coverUrls(int $max = 4): array
    {
        if ($this->cover_url) return [$this->cover_url];
        return $this->albums->take($max)->pluck('cover_url')->filter()->values()->all();
    }
}
