<?php

namespace App\Jobs;

use App\Models\Album;
use App\Models\ExternalIdentifier;
use App\Models\Genre;
use App\Services\Music\MusicManager;
use App\Services\Music\ProviderUnavailable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Str;

/**
 * Enriquecimento opcional: vincula o MBID (MusicBrainz) via código de barras (UPC) e importa gêneros.
 * Roda depois da resposta (dispatchAfterResponse) para não atrasar o usuário; falhas são apenas registradas.
 */
class EnrichAlbumFromMusicBrainz
{
    use Dispatchable;

    public function __construct(public int $albumId) {}

    public function handle(MusicManager $music): void
    {
        $album = Album::find($this->albumId);
        if (! $album || ! $album->upc) return;

        try {
            $found = $music->musicbrainz()->findByBarcode($album->upc);
            if (! $found || ! $found['release_group_id']) return;
            $mbid = $found['release_group_id'];

            if (! ExternalIdentifier::where(['source' => 'musicbrainz', 'external_id' => $mbid])->exists()) {
                $album->externalIdentifiers()->create([
                    'source' => 'musicbrainz', 'external_id' => $mbid, 'url' => 'https://musicbrainz.org/release-group/'.$mbid,
                ]);
            }
            if ($album->genres()->doesntExist()) {
                foreach ($music->musicbrainz()->releaseGroupGenres($mbid) as $name) {
                    $genre = Genre::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
                    $album->genres()->syncWithoutDetaching([$genre->id]);
                }
            }
            if (! $album->cover_url) {
                $album->update(['cover_url' => 'https://coverartarchive.org/release-group/'.$mbid.'/front-500', 'cover_source' => 'coverartarchive']);
            }
        } catch (ProviderUnavailable) {
            // Falha já registrada pelo provedor; enriquecimento é opcional.
        }
    }
}
