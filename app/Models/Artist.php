<?php

namespace App\Models;

use App\Support\Music\Images;
use Illuminate\Database\Eloquent\Model;

class Artist extends Model
{
    protected $guarded = [];
    protected $casts = ['genres' => 'array', 'details_synced_at' => 'datetime'];

    public function getRouteKeyName(): string { return 'slug'; }

    public function albums() { return $this->belongsToMany(Album::class)->withPivot(['is_primary', 'position']); }
    public function tracks() { return $this->belongsToMany(Track::class, 'track_artist')->withPivot('is_primary'); }
    public function externalIdentifiers() { return $this->hasMany(ArtistExternalIdentifier::class); }
    public function fans() { return $this->belongsToMany(User::class, 'favorite_artists')->withTimestamps(); }

    public function image(int $size = 300): ?string { return Images::cover($this->image_url, $size); }
    public function externalId(string $source): ?string { return $this->externalIdentifiers->firstWhere('source', $source)?->external_id; }
}
