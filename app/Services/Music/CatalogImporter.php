<?php

namespace App\Services\Music;

use App\Jobs\EnrichAlbumFromMusicBrainz;
use App\Models\Album;
use App\Models\Artist;
use App\Models\ArtistExternalIdentifier;
use App\Models\ExternalIdentifier;
use App\Models\Genre;
use App\Models\Track;
use App\Models\TrackExternalIdentifier;
use App\Support\Music\Normalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Transforma dados normalizados das fontes em registros do catálogo COMPARTILHADO.
 * Um lançamento nunca é cadastrado duas vezes: busca por ID externo, UPC e chave de deduplicação
 * (título-base + artista + tipo + edição). Edições diferentes continuam sendo registros distintos.
 */
class CatalogImporter
{
    public function __construct(private MusicManager $music) {}

    // ---------------------------------------------------------------- álbuns

    /** @throws ProviderUnavailable */
    public function album(string $source, string $id): ?Album
    {
        if ($existing = $this->findAlbumByExternal($source, $id)) return $existing;
        $data = $this->music->albumDetail($source, $id);
        return $data ? $this->persistAlbum($data) : null;
    }

    public function persistAlbum(array $d): Album
    {
        $album = DB::transaction(function () use ($d) {
            $artists = array_values(array_filter($d['artists'] ?: [$d['artist'] ?? null]));
            $primary = $d['artist'] ?: ($artists[0] ?? 'Artistas variados');
            $type = Normalizer::releaseType($d['type'] ?? null, $d['title']);
            $key = Normalizer::albumKey($d['title'], $primary, $type);

            $album = $this->findAlbumByExternal($d['source'], $d['id'])
                ?? $this->findAlbumByUpc($d['upc'] ?? null)
                ?? $this->findAlbumByKey($key, $d['year'] ?? null);

            $attrs = [
                'release_date' => $d['date'] && strlen($d['date']) === 10 ? $d['date'] : null,
                'release_year' => $d['year'] ?? null, 'track_count' => $d['track_count'] ?: (count($d['tracks']) ?: null),
                'label' => $d['label'] ?? null, 'cover_url' => $d['cover'] ?? null, 'upc' => $d['upc'] ?? null,
                'duration_ms' => $d['duration_ms'] ?? null,
            ];

            if (! $album) {
                $album = Album::create($attrs + [
                    'title' => $d['title'], 'slug' => $this->uniqueSlug(Album::class, Str::slug($d['title'].' '.$primary), $d['year'] ?? null),
                    'release_type' => $type, 'dedupe_key' => $key, 'edition' => Normalizer::split($d['title'])['edition'] ?: null,
                    'cover_source' => ! empty($d['cover']) ? $d['source'] : null,
                    'reference_links' => $d['url'] ? [$d['source'] => $d['url']] : null, 'details_synced_at' => now(),
                ]);
            } else {
                // Preenche apenas o que está faltando; nunca sobrescreve dados já curados.
                $fill = collect($attrs)->filter(fn ($v, $k) => $v !== null && blank($album->{$k}))->all();
                if (empty($album->cover_url) && ! empty($d['cover'])) $fill['cover_source'] = $d['source'];
                $links = $album->reference_links ?? [];
                if ($d['url'] && ! isset($links[$d['source']])) $fill['reference_links'] = $links + [$d['source'] => $d['url']];
                $album->update($fill + ['details_synced_at' => now()]);
            }

            foreach (array_values($artists ?: [$primary]) as $position => $name) {
                $artist = $this->artistFor($name, $position === 0 ? $d['source'] : null, $position === 0 ? ($d['artist_id'] ?? null) : null);
                $album->artists()->syncWithoutDetaching([$artist->id => ['is_primary' => $position === 0 && ! $album->artists()->wherePivot('is_primary', true)->exists(), 'position' => $position]]);
            }

            foreach (array_filter($d['genres'] ?? []) as $name) {
                $genre = Genre::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
                $album->genres()->syncWithoutDetaching([$genre->id]);
            }

            if (! ExternalIdentifier::where(['source' => $d['source'], 'external_id' => $d['id']])->exists()) {
                $album->externalIdentifiers()->create(['source' => $d['source'], 'external_id' => $d['id'], 'url' => $d['url'] ?? null]);
            }

            $this->persistTracks($album, $d);
            return $album;
        });

        if (config('music.enrich_musicbrainz') && $album->wasRecentlyCreated !== false && ! $album->externalIdentifiers()->where('source', 'musicbrainz')->exists()) {
            EnrichAlbumFromMusicBrainz::dispatchAfterResponse($album->id);
        }
        return $album->load('artists');
    }

    private function persistTracks(Album $album, array $d): void
    {
        $albumArtists = $album->artists()->get();
        foreach (array_values($d['tracks'] ?? []) as $index => $t) {
            $number = (int) ($t['track_number'] ?: $index + 1);
            $disc = (int) ($t['disc_number'] ?: 1);
            $track = $this->findTrackByExternal($t['source'], $t['id'])
                ?? Track::where(['album_id' => $album->id, 'disc_number' => $disc, 'track_number' => $number])->first();
            if (! $track) {
                $track = Track::create([
                    'album_id' => $album->id, 'title' => $t['title'], 'track_number' => $number, 'disc_number' => $disc,
                    'duration_ms' => $t['duration_ms'] ?? null, 'preview_url' => $t['preview'] ?? null,
                    'isrc' => $t['isrc'] ?? null, 'explicit' => (bool) ($t['explicit'] ?? false), 'cover_url' => $album->cover_url,
                ]);
                $track->update(['slug' => $this->trackSlug($track->title, $track->id)]);
            } else {
                $track->update(collect([
                    'duration_ms' => $t['duration_ms'] ?? null, 'preview_url' => $t['preview'] ?? null, 'isrc' => $t['isrc'] ?? null,
                ])->filter(fn ($v, $k) => $v !== null && blank($track->{$k}))->all());
            }

            if (! TrackExternalIdentifier::where(['source' => $t['source'], 'external_id' => $t['id']])->exists()) {
                $track->externalIdentifiers()->create(['source' => $t['source'], 'external_id' => $t['id'], 'url' => $t['url'] ?? null]);
            }

            if (! $track->artists()->exists()) {
                $name = $t['artist'] ?? $album->artists()->first()?->name;
                $artist = $albumArtists->first(fn ($a) => Normalizer::plain($a->name) === Normalizer::plain((string) $name))
                    ?? ($name ? $this->artistFor($name) : $albumArtists->first());
                if ($artist) $track->artists()->syncWithoutDetaching([$artist->id => ['is_primary' => true]]);
            }
        }
    }

    // ---------------------------------------------------------------- faixas

    public function track(string $source, string $id): ?Track
    {
        if ($existing = $this->findTrackByExternal($source, $id)) return $existing;
        $data = $this->music->trackDetail($source, $id);
        if (! $data) return null;

        if (! empty($data['album_id'])) {
            $this->album($source, $data['album_id']);
            if ($track = $this->findTrackByExternal($source, $id)) return $track;
        }
        // Faixa sem álbum recuperável: registra mesmo assim (avulsa).
        return DB::transaction(function () use ($data, $source, $id) {
            $track = Track::create([
                'title' => $data['title'], 'duration_ms' => $data['duration_ms'], 'preview_url' => $data['preview'],
                'isrc' => $data['isrc'], 'explicit' => $data['explicit'], 'cover_url' => $data['cover'],
            ]);
            $track->update(['slug' => $this->trackSlug($track->title, $track->id)]);
            $track->externalIdentifiers()->create(['source' => $source, 'external_id' => $id, 'url' => $data['url']]);
            if ($data['artist']) $track->artists()->attach($this->artistFor($data['artist'], $source, $data['artist_id'])->id, ['is_primary' => true]);
            return $track;
        });
    }

    // ---------------------------------------------------------------- artistas

    public function artist(string $source, string $id): ?Artist
    {
        if ($existing = $this->findArtistByExternal($source, $id)) return $existing;
        $data = $this->music->artistDetail($source, $id);
        if (! $data) return null;
        $artist = $this->artistFor($data['name'], $source, $id);
        $artist->update(array_filter(['image_url' => $artist->image_url ?: ($data['image'] ?? null), 'country' => $artist->country ?: ($data['country'] ?? null)]));
        return $artist;
    }

    /** Encontra ou cria o artista (por ID externo, senão por slug do nome). */
    public function artistFor(string $name, ?string $source = null, ?string $externalId = null, ?string $image = null): Artist
    {
        $artist = ($source && $externalId) ? $this->findArtistByExternal($source, $externalId) : null;
        $artist ??= Artist::where('slug', Normalizer::artistSlug($name))->first();
        $artist ??= Artist::create(['name' => $name, 'slug' => $this->uniqueSlug(Artist::class, Normalizer::artistSlug($name)), 'image_url' => $image]);

        if ($source && $externalId && ! ArtistExternalIdentifier::where(['source' => $source, 'external_id' => $externalId])->exists()) {
            $artist->externalIdentifiers()->create(['source' => $source, 'external_id' => $externalId]);
        }
        return $artist;
    }

    // ---------------------------------------------------------------- buscas locais

    public function findAlbumByExternal(string $source, string $id): ?Album
    {
        return Album::whereHas('externalIdentifiers', fn ($q) => $q->where(['source' => $source, 'external_id' => $id]))->first();
    }

    private function findAlbumByUpc(?string $upc): ?Album
    {
        return $upc ? Album::where('upc', $upc)->first() : null;
    }

    private function findAlbumByKey(string $key, ?int $year): ?Album
    {
        return Album::where('dedupe_key', $key)->get()->first(
            fn ($a) => ! $year || ! $a->release_year || abs($a->release_year - $year) <= 1
        );
    }

    public function findTrackByExternal(string $source, string $id): ?Track
    {
        return Track::whereHas('externalIdentifiers', fn ($q) => $q->where(['source' => $source, 'external_id' => $id]))->first();
    }

    public function findArtistByExternal(string $source, string $id): ?Artist
    {
        return Artist::whereHas('externalIdentifiers', fn ($q) => $q->where(['source' => $source, 'external_id' => $id]))->first();
    }

    // ---------------------------------------------------------------- util

    /** @param class-string<Model> $model */
    private function uniqueSlug(string $model, string $base, ?int $year = null): string
    {
        $base = $base ?: 'item';
        $candidates = [$base, $year ? "{$base}-{$year}" : null];
        foreach (array_filter($candidates) as $slug) {
            if (! $model::where('slug', $slug)->exists()) return $slug;
        }
        $i = 2;
        while ($model::where('slug', "{$base}-{$i}")->exists()) $i++;
        return "{$base}-{$i}";
    }

    private function trackSlug(string $title, int $id): string
    {
        return Str::limit(Str::slug($title), 60, '').'-'.$id;
    }
}
