<?php

namespace App\Models;

use App\Support\Username;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Chaves de privacidade e valor padrão (true = público). */
    /** Cores de destaque disponíveis no perfil (nome => hex). */
    public const ACCENTS = ['azul' => '#1f5fd6', 'indigo' => '#4f46e5', 'roxo' => '#7048e8', 'rosa' => '#d6336c', 'laranja' => '#e8590c', 'verde' => '#0f9d6b', 'grafite' => '#343a40'];

    public function accentHex(): ?string
    {
        return self::ACCENTS[$this->accent] ?? null;
    }

    public const PRIVACY_DEFAULTS = [
        'reviews' => true, 'favorites' => true, 'library' => true, 'lists' => true, 'stats' => true, 'activity' => true, 'follows' => true,
        // Dados de reprodução do Spotify só ficam públicos se o próprio usuário optar.
        'spotify' => false,
    ];

    protected $fillable = ['name', 'username', 'display_name', 'email', 'password', 'bio', 'avatar_url', 'banner_url', 'location', 'links', 'is_private', 'privacy', 'username_changed_at', 'accent', 'banner_position', 'card_prefs'];

    /** Cada conta nasce com um UUID permanente; o username é sempre gravado normalizado (minúsculo). */
    protected static function booted(): void
    {
        static::creating(function (self $user) {
            $user->uuid ??= (string) Str::uuid();
            if ($user->username) $user->username = Username::normalize($user->username);
        });
    }

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_private' => 'boolean',
            'privacy' => 'array',
            'links' => 'array',
            'card_prefs' => 'array',
            'username_changed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string { return 'username'; }

    /** Resolve /@Nome sem diferenciar maiúsculas e redireciona usernames antigos para o atual. */
    public function resolveRouteBinding($value, $field = null)
    {
        $name = Username::normalize($value);
        if ($user = static::whereRaw('lower(username) = ?', [$name])->first()) return $user;
        if ($old = UsernameRedirect::with('user')->where('username', $name)->first()) {
            $uri = preg_replace('~@'.preg_quote((string) $value, '~').'~i', '@'.$old->user->username, request()->getRequestUri(), 1);
            throw new HttpResponseException(redirect($uri, 301));
        }
        return null;
    }

    public function profileUrl(string $tab = ''): string
    {
        return $tab ? route('profile.tab', [$this->username, $tab]) : route('profile.show', [$this->username]);
    }

    public function usernameLockedUntil(): ?Carbon
    {
        $until = $this->username_changed_at?->copy()->addDays(Username::COOLDOWN_DAYS);
        return $until && $until->isFuture() ? $until : null;
    }

    public function reviews() { return $this->hasMany(Review::class); }
    public function trackReviews() { return $this->hasMany(TrackReview::class); }
    public function library() { return $this->hasMany(LibraryEntry::class); }
    public function lists() { return $this->hasMany(MusicList::class); }
    public function activities() { return $this->hasMany(Activity::class); }
    public function collages() { return $this->hasMany(Collage::class); }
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
