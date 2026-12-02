<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Chaves de privacidade e valor padrão (true = público). */
    public const PRIVACY_DEFAULTS = [
        'reviews' => true, 'favorites' => true, 'lists' => true, 'stats' => true, 'activity' => true, 'follows' => true,
    ];

    protected $fillable = ['name', 'username', 'display_name', 'email', 'password', 'bio', 'avatar_url', 'is_private', 'privacy'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_private' => 'boolean',
            'privacy' => 'array',
        ];
    }

    public function getRouteKeyName(): string { return 'username'; }

    public function reviews() { return $this->hasMany(Review::class); }
    public function trackReviews() { return $this->hasMany(TrackReview::class); }
    public function library() { return $this->hasMany(LibraryEntry::class); }
    public function lists() { return $this->hasMany(MusicList::class); }
    public function activities() { return $this->hasMany(Activity::class); }
    public function favoriteAlbums() { return $this->belongsToMany(Album::class, 'favorites')->withPivot('highlight_position')->withTimestamps(); }
    public function favoriteTracks() { return $this->belongsToMany(Track::class, 'favorite_tracks')->withTimestamps(); }
    public function favoriteArtists() { return $this->belongsToMany(Artist::class, 'favorite_artists')->withTimestamps(); }
    public function followers() { return $this->belongsToMany(self::class, 'follows', 'followed_id', 'follower_id')->withTimestamps(); }
    public function following() { return $this->belongsToMany(self::class, 'follows', 'follower_id', 'followed_id')->withTimestamps(); }
    public function spotifyConnection() { return $this->hasOne(SpotifyConnection::class); }

    public function shownName(): string { return $this->display_name ?: $this->name; }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->shownName(), 0, 1));
    }

    public function isFollowing(User $other): bool
    {
        return $this->following()->whereKey($other->id)->exists();
    }

    /** O visitante (ou o próprio dono) pode ver a seção do perfil? */
    public function showsSection(string $section, ?User $viewer = null): bool
    {
        if ($viewer && $viewer->is($this)) return true;
        if ($this->is_private && ! ($viewer && $viewer->isFollowing($this))) return false;
        return (bool) (($this->privacy ?? [])[$section] ?? self::PRIVACY_DEFAULTS[$section] ?? true);
    }
}
