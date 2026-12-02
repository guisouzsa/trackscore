<?php

namespace App\Models;

use App\Support\Music\Images;
use App\Support\Music\Normalizer;
use Illuminate\Database\Eloquent\Model;

class Track extends Model
{
    protected $guarded = [];
    protected $casts = ['explicit' => 'boolean'];

    public function getRouteKeyName(): string { return 'slug'; }

    public function album() { return $this->belongsTo(Album::class); }
    public function artists() { return $this->belongsToMany(Artist::class, 'track_artist')->withPivot('is_primary')->orderByDesc('track_artist.is_primary'); }
    public function reviews() { return $this->hasMany(TrackReview::class); }
    public function externalIdentifiers() { return $this->hasMany(TrackExternalIdentifier::class); }
    public function lists() { return $this->belongsToMany(MusicList::class, 'track_music_list')->withPivot(['position', 'note']); }

    public function artistNames(): string { return $this->artists->pluck('name')->join(', '); }
    public function cover(int $size = 300): ?string { return Images::cover($this->cover_url ?: $this->album?->cover_url, $size); }
    public function durationLabel(): ?string { return Normalizer::duration($this->duration_ms); }
}
