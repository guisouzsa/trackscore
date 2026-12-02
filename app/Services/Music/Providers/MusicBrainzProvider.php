<?php

namespace App\Services\Music\Providers;

use App\Support\Music\Normalizer;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;

/**
 * MusicBrainz (aberto, sem chave, ~1 req/s, exige User-Agent) + Cover Art Archive (capas por MBID).
 * Usado como reserva de busca e para enriquecer identificadores (MBID) e gêneros.
 */
class MusicBrainzProvider extends Provider
{
    private const BASE = 'https://musicbrainz.org/ws/2';

    public function name(): string { return 'musicbrainz'; }

    public static function coverUrl(string $releaseGroupMbid, int $size = 500): string
    {
        return "https://coverartarchive.org/release-group/{$releaseGroupMbid}/front-{$size}";
    }

    public function search(string $query, array $types = ['artist', 'album', 'track'], int $limit = 8): array
    {
        $types = array_values(array_intersect($types, ['artist', 'album'])); // gravações isoladas não têm capa/lançamento confiável
        $out = ['artists' => [], 'albums' => [], 'tracks' => []];
        if (! $types) return $out;

        $this->guard(count($types));
        $paths = ['artist' => '/artist', 'album' => '/release-group'];
        $responses = Http::pool(function (Pool $pool) use ($types, $paths, $query, $limit) {
            return collect($types)->map(fn ($type) => $pool->as($type)->acceptJson()
                ->withUserAgent(config('services.musicbrainz.user_agent'))
                ->timeout((int) config('music.providers.musicbrainz.timeout'))->connectTimeout(4)
                ->get(self::BASE.$paths[$type], ['query' => $query, 'fmt' => 'json', 'limit' => $limit]))->all();
        });

        $failed = 0;
        foreach ($types as $type) {
            try {
                $json = $this->read($responses[$type]);
            } catch (\App\Services\Music\ProviderUnavailable $e) {
                if (++$failed === count($types)) throw $e;
                continue;
            }
            if ($type === 'artist') {
                foreach ($json['artists'] ?? [] as $a) $out['artists'][] = $this->mapArtist($a);
            } else {
                foreach ($json['release-groups'] ?? [] as $g) if ($album = $this->mapGroup($g)) $out['albums'][] = $album;
            }
        }
        return $out;
    }

    public function album(string $id): ?array
    {
        $group = $this->getJson(self::BASE."/release-group/{$id}", ['inc' => 'artist-credits+genres+releases', 'fmt' => 'json']);
        if (! $group) return null;
        $album = $this->mapGroup($group);
        if (! $album) return null;
        $album['genres'] = array_values(array_column($group['genres'] ?? [], 'name'));

        $releases = collect($group['releases'] ?? [])->where('status', 'Official')->sortBy('date')->values();
        $release = $releases->first() ?? collect($group['releases'] ?? [])->sortBy('date')->first();
        if ($release) {
            $detail = $this->getJson(self::BASE."/release/{$release['id']}", ['inc' => 'recordings+isrcs+labels', 'fmt' => 'json']);
            if ($detail) {
                $album['upc'] = $detail['barcode'] ?? null;
                $album['label'] = $detail['label-info'][0]['label']['name'] ?? null;
                $album['date'] = $detail['date'] ?? $album['date'];
                foreach (($detail['media'] ?? []) as $medium) {
                    foreach ($medium['tracks'] ?? [] as $t) {
                        $album['tracks'][] = [
                            'kind' => 'track', 'source' => 'musicbrainz', 'id' => (string) ($t['recording']['id'] ?? $t['id']),
                            'title' => $t['title'], 'artist' => $album['artist'], 'artists' => $album['artists'], 'artist_id' => $album['artist_id'],
                            'album' => $album['title'], 'album_id' => $id, 'cover' => $album['cover'],
                            'duration_ms' => $t['length'] ?? null, 'track_number' => (int) ($t['position'] ?? 0),
                            'disc_number' => (int) ($medium['position'] ?? 1), 'preview' => null,
                            'isrc' => $t['recording']['isrcs'][0] ?? null, 'url' => 'https://musicbrainz.org/recording/'.($t['recording']['id'] ?? ''),
                            'explicit' => false, 'year' => $album['year'],
                        ];
                    }
                }
                $album['track_count'] = count($album['tracks']) ?: null;
                $album['duration_ms'] = array_sum(array_column($album['tracks'], 'duration_ms')) ?: null;
            }
        }
        return $album;
    }

    public function artist(string $id): ?array
    {
        $json = $this->getJson(self::BASE."/artist/{$id}", ['inc' => 'genres+url-rels', 'fmt' => 'json']);
        if (! $json) return null;
        $artist = $this->mapArtist($json);
        $artist['genres'] = array_values(array_column($json['genres'] ?? [], 'name'));
        foreach ($json['relations'] ?? [] as $rel) {
            if (($rel['type'] ?? '') === 'wikidata') $artist['wikidata'] = basename($rel['url']['resource'] ?? '');
        }
        return $artist;
    }

    public function artistAlbums(string $id, int $limit = 60): array
    {
        $json = $this->getJson(self::BASE.'/release-group', ['artist' => $id, 'fmt' => 'json', 'limit' => $limit]);
        return collect($json['release-groups'] ?? [])->map(fn ($g) => $this->mapGroup($g))->filter()->values()->all();
    }

    /** Procura o release-group por código de barras (UPC) — enriquecimento por identificador exato. */
    public function findByBarcode(string $upc): ?array
    {
        $json = $this->getJson(self::BASE.'/release', ['query' => "barcode:{$upc}", 'fmt' => 'json', 'limit' => 1]);
        $release = $json['releases'][0] ?? null;
        if (! $release) return null;
        return [
            'release_id' => $release['id'],
            'release_group_id' => $release['release-group']['id'] ?? null,
            'type' => $release['release-group']['primary-type'] ?? null,
        ];
    }

    public function releaseGroupGenres(string $id): array
    {
        $json = $this->getJson(self::BASE."/release-group/{$id}", ['inc' => 'genres', 'fmt' => 'json']);
        return array_values(array_column($json['genres'] ?? [], 'name'));
    }

    // ---------------------------------------------------------------- mapeamento

    private function mapArtist(array $a): array
    {
        return [
            'kind' => 'artist', 'source' => 'musicbrainz', 'id' => $a['id'], 'name' => $a['name'] ?? '',
            'image' => null, 'url' => 'https://musicbrainz.org/artist/'.$a['id'],
            'genres' => array_values(array_column($a['genres'] ?? [], 'name')), 'country' => $a['country'] ?? null,
            'disambiguation' => $a['disambiguation'] ?? null,
        ];
    }

    private function mapGroup(array $g): ?array
    {
        if (empty($g['id']) || empty($g['title'])) return null;
        $credits = collect($g['artist-credit'] ?? []);
        $names = $credits->map(fn ($c) => $c['name'] ?? ($c['artist']['name'] ?? null))->filter()->values()->all();
        $secondary = array_map('strtolower', $g['secondary-types'] ?? []);
        $type = $secondary ? ($secondary[0] === 'compilation' ? 'compilation' : $secondary[0]) : ($g['primary-type'] ?? 'album');
        $date = $g['first-release-date'] ?? null;
        return [
            'kind' => 'album', 'source' => 'musicbrainz', 'id' => $g['id'], 'title' => $g['title'],
            'artist' => $names[0] ?? null, 'artists' => $names,
            'artist_id' => $credits->first()['artist']['id'] ?? null,
            'cover' => self::coverUrl($g['id'], 500), 'date' => $date, 'year' => Normalizer::year($date),
            'type' => Normalizer::releaseType($type, $g['title']), 'track_count' => null,
            'url' => 'https://musicbrainz.org/release-group/'.$g['id'], 'explicit' => false,
            'genres' => [], 'upc' => null, 'label' => null, 'duration_ms' => null, 'tracks' => [],
        ];
    }
}
