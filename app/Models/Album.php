<?php

namespace App\Models;

use App\Support\Music\Images;
use App\Support\Music\Normalizer;
use Illuminate\Database\Eloquent\Model;

class Album extends Model
{
    protected $guarded = [];
    protected $casts = ['release_date' => 'date', 'reference_links' => 'array', 'details_synced_at' => 'datetime'];

    public function getRouteKeyName(): string { return 'slug'; }

    public function artists() { return $this->belongsToMany(Artist::class)->withPivot(['is_primary', 'position'])->orderByDesc('album_artist.is_primary')->orderBy('album_artist.position'); }
    public function reviews() { return $this->hasMany(Review::class); }
    public function genres() { return $this->belongsToMany(Genre::class); }
    public function externalIdentifiers() { return $this->hasMany(ExternalIdentifier::class); }
    public function tracks() { return $this->hasMany(Track::class)->orderBy('disc_number')->orderBy('track_number'); }
    public function libraryEntries() { return $this->hasMany(LibraryEntry::class); }
    public function lists() { return $this->belongsToMany(MusicList::class, 'album_music_list')->withPivot(['position', 'note']); }

    public function primaryArtist(): ?Artist { return $this->artists->first(); }
    public function artistNames(): string { return $this->artists->pluck('name')->join(', '); }
    public function cover(int $size = 300): ?string { return Images::cover($this->cover_url, $size); }
    public function typeLabel(): string { return Normalizer::typeLabel($this->release_type); }
    public function durationLabel(): ?string { return Normalizer::duration($this->duration_ms); }

    public function externalLink(string $source): ?string
    {
        return $this->externalIdentifiers->firstWhere('source', $source)?->url;
    }
}
