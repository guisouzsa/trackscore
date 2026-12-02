<?php

namespace App\Services\Music\Providers;

use App\Support\Music\Normalizer;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;

/** iTunes Search API (sem chave, ~20 req/min por IP). Usada como complemento/reserva. */
class ItunesProvider extends Provider
{
    private const BASE = 'https://itunes.apple.com';

    public function name(): string { return 'itunes'; }

    public function search(string $query, array $types = ['artist', 'album', 'track'], int $limit = 8): array
    {
        $entities = ['artist' => 'musicArtist', 'album' => 'album', 'track' => 'song'];
        $this->guard(count($types));
        $country = config('music.country', 'BR');
        $responses = Http::pool(function (Pool $pool) use ($types, $entities, $query, $limit, $country) {
            return collect($types)->map(fn ($type) => $pool->as($type)->acceptJson()
                ->timeout((int) config('music.providers.itunes.timeout'))->connectTimeout(4)
                ->get(self::BASE.'/search', ['term' => $query, 'media' => 'music', 'entity' => $entities[$type],
                    'limit' => $limit, 'country' => $country]))->all();
        });

        $out = ['artists' => [], 'albums' => [], 'tracks' => []];
        $failed = 0;
        foreach ($types as $type) {
            try {
                $json = $this->read($responses[$type]);
            } catch (\App\Services\Music\ProviderUnavailable $e) {
                if (++$failed === count($types)) throw $e;
                continue;
            }
            foreach ($json['results'] ?? [] as $row) {
                $item = match ($type) { 'artist' => $this->mapArtist($row), 'album' => $this->mapAlbum($row), 'track' => $this->mapTrack($row) };
                if ($item) $out[$type.'s'][] = $item;
            }
        }
        return $out;
    }

    public function album(string $id): ?array
    {
        $json = $this->getJson(self::BASE.'/lookup', ['id' => $id, 'entity' => 'song', 'country' => config('music.country', 'BR')]);
        $rows = $json['results'] ?? [];
        $collection = collect($rows)->firstWhere('wrapperType', 'collection');
        if (! $collection) return null;
        $album = $this->mapAlbum($collection);
        if (! $album) return null;
        $album['label'] = $collection['copyright'] ?? null;
        $album['tracks'] = collect($rows)->where('wrapperType', 'track')->map(function ($t) use ($album) {
            $track = $this->mapTrack($t);
            if ($track) $track['year'] = $album['year'];
            return $track;
        })->filter()->values()->all();
        $album['duration_ms'] = array_sum(array_column($album['tracks'], 'duration_ms')) ?: null;
        return $album;
    }

    public function track(string $id): ?array
    {
        $json = $this->getJson(self::BASE.'/lookup', ['id' => $id, 'country' => config('music.country', 'BR')]);
        $row = collect($json['results'] ?? [])->firstWhere('wrapperType', 'track');
        return $row ? $this->mapTrack($row) : null;
    }

    public function artistAlbums(string $id, int $limit = 60): array
    {
        $json = $this->getJson(self::BASE.'/lookup', ['id' => $id, 'entity' => 'album', 'limit' => $limit, 'country' => config('music.country', 'BR')]);
        return collect($json['results'] ?? [])->where('wrapperType', 'collection')->map(fn ($r) => $this->mapAlbum($r))->filter()->values()->all();
    }

    private function art(array $r): ?string
    {
        $url = $r['artworkUrl100'] ?? null;
        return $url ? preg_replace('#/\d+x\d+bb\.(jpg|png)$#', '/1000x1000bb.$1', $url) : null;
    }

    private function mapArtist(array $r): ?array
    {
        if (empty($r['artistId']) || empty($r['artistName'])) return null;
        return [
            'kind' => 'artist', 'source' => 'itunes', 'id' => (string) $r['artistId'], 'name' => $r['artistName'],
            'image' => null, 'url' => $r['artistLinkUrl'] ?? null, 'genres' => array_filter([$r['primaryGenreName'] ?? null]),
        ];
    }

    private function mapAlbum(array $r): ?array
    {
        if (empty($r['collectionId']) || empty($r['collectionName']) || empty($r['artistName'])) return null;
        $date = isset($r['releaseDate']) ? substr($r['releaseDate'], 0, 10) : null;
        return [
            'kind' => 'album', 'source' => 'itunes', 'id' => (string) $r['collectionId'], 'title' => $r['collectionName'],
            'artist' => $r['artistName'], 'artists' => [$r['artistName']],
            'artist_id' => isset($r['artistId']) ? (string) $r['artistId'] : null,
            'cover' => $this->art($r), 'date' => $date, 'year' => Normalizer::year($date),
            'type' => Normalizer::releaseType($r['collectionType'] ?? null, $r['collectionName']),
            'track_count' => $r['trackCount'] ?? null, 'url' => $r['collectionViewUrl'] ?? null,
            'explicit' => ($r['collectionExplicitness'] ?? '') === 'explicit',
            'genres' => array_filter([$r['primaryGenreName'] ?? null]), 'upc' => null, 'label' => null,
            'duration_ms' => null, 'tracks' => [],
        ];
    }

    private function mapTrack(array $r): ?array
    {
        if (empty($r['trackId']) || empty($r['trackName']) || empty($r['artistName'])) return null;
        return [
            'kind' => 'track', 'source' => 'itunes', 'id' => (string) $r['trackId'], 'title' => $r['trackName'],
            'artist' => $r['artistName'], 'artists' => [$r['artistName']],
            'artist_id' => isset($r['artistId']) ? (string) $r['artistId'] : null,
            'album' => $r['collectionName'] ?? null, 'album_id' => isset($r['collectionId']) ? (string) $r['collectionId'] : null,
            'cover' => $this->art($r), 'duration_ms' => $r['trackTimeMillis'] ?? null,
            'track_number' => $r['trackNumber'] ?? null, 'disc_number' => $r['discNumber'] ?? 1,
            'preview' => $r['previewUrl'] ?? null, 'isrc' => null, 'url' => $r['trackViewUrl'] ?? null,
            'explicit' => ($r['trackExplicitness'] ?? '') === 'explicit',
            'year' => Normalizer::year($r['releaseDate'] ?? null),
        ];
    }
}
