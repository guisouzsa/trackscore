<?php

namespace App\Services\Music;

use App\Models\Artist;

/** Biografia (Wikipedia, CC BY-SA), foto e gêneros do artista — apenas o que as fontes realmente fornecem. */
class ArtistEnricher
{
    public function __construct(private MusicManager $music) {}

    public function enrich(Artist $artist): Artist
    {
        if ($artist->details_synced_at && $artist->details_synced_at->gt(now()->subDays(7))) return $artist;

        $attrs = ['details_synced_at' => now()];

        if (! $artist->image_url && ($deezerId = $artist->externalId('deezer'))) {
            try {
                $remote = $this->music->artistDetail('deezer', $deezerId);
                if ($remote && $remote['image']) $attrs['image_url'] = $remote['image'];
            } catch (ProviderUnavailable) {
            }
        }

        if (! $artist->bio) {
            try {
                $wiki = $this->music->wikipedia->artistSummary($artist->name);
            } catch (ProviderUnavailable) {
                $wiki = null;
            }
            if ($wiki && $wiki['bio']) {
                $attrs['bio'] = $wiki['bio'];
                $attrs['bio_source'] = $wiki['url'];
                if (! $artist->image_url && empty($attrs['image_url']) && $wiki['image']) $attrs['image_url'] = $wiki['image'];
            }
        }

        if (! $artist->genres) {
            $genres = $artist->albums()->with('genres')->get()->flatMap(fn ($a) => $a->genres->pluck('name'))->countBy()->sortDesc()->keys()->take(5)->values()->all();
            if ($genres) $attrs['genres'] = $genres;
        }

        $artist->update($attrs);
        return $artist;
    }
}
