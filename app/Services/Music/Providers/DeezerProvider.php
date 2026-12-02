<?php

namespace App\Services\Music\Providers;

use App\Support\Music\Normalizer;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;

/** Deezer API pública (sem chave). Fonte principal: busca, discografia, tracklist, charts. */
class DeezerProvider extends Provider
{
    private const BASE = 'https://api.deezer.com';

    public function name(): string { return 'deezer'; }

    public function search(string $query, array $types = ['artist', 'album', 'track'], int $limit = 8): array
    {
        $this->guard(count($types));
        $responses = \Illuminate\Support\Facades\Http::pool(function (Pool $pool) use ($types, $query, $limit) {
            return collect($types)->map(fn ($type) => $pool->as($type)->acceptJson()
                ->timeout((int) config('music.providers.deezer.timeout'))->connectTimeout(4)
                ->get(self::BASE."/search/{$type}", ['q' => $query, 'limit' => $limit]))->all();
        });

        $out = ['artists' => [], 'albums' => [], 'tracks' => []];
        $failed = 0;
        foreach ($types as $type) {
            try {
                $json = $this->read($responses[$type]);
            } catch (\App\Services\Music\ProviderUnavailable $e) {
                $failed++;
                if ($failed === count($types)) throw $e;
                continue;
            }
            $rows = $json['data'] ?? [];
            $out[$type.'s'] = array_values(array_filter(array_map(fn ($r) => match ($type) {
                'artist' => $this->mapArtist($r), 'album' => $this->mapAlbum($r), 'track' => $this->mapTrack($r),
            }, $rows)));
        }
        return $out;
    }

    public function album(string $id): ?array
    {
        $this->guard(2);
        $responses = \Illuminate\Support\Facades\Http::pool(fn (Pool $pool) => [
            $pool->as('album')->acceptJson()->timeout(8)->connectTimeout(4)->get(self::BASE."/album/{$id}"),
            $pool->as('tracks')->acceptJson()->timeout(8)->connectTimeout(4)->get(self::BASE."/album/{$id}/tracks", ['limit' => 300]),
        ]);
        $json = $this->read($responses['album']);
        if (! $json || isset($json['error'])) return null;

        $album = $this->mapAlbum($json);
        if (! $album) return null;
        $album['label'] = $json['label'] ?? null;
        $album['upc'] = $json['upc'] ?? null;
        $album['duration_ms'] = isset($json['duration']) ? (int) $json['duration'] * 1000 : null;
        $album['date'] = $json['release_date'] ?? null;
        $album['year'] = Normalizer::year($album['date']);
        $album['genres'] = array_values(array_filter(array_column($json['genres']['data'] ?? [], 'name')));
        $album['artists'] = array_values(array_unique(array_filter(array_column($json['contributors'] ?? [], 'name')))) ?: $album['artists'];

        $tracksJson = $this->read($responses['tracks']) ?? [];
        $album['tracks'] = array_values(array_filter(array_map(function ($t) use ($album) {
            $track = $this->mapTrack($t + ['album' => ['id' => $album['id'], 'title' => $album['title']]]);
            if (! $track) return null;
            $track['album'] = $album['title'];
            $track['album_id'] = $album['id'];
            $track['cover'] = $album['cover'];
            $track['year'] = $album['year'];
            return $track;
        }, $tracksJson['data'] ?? [])));
        $album['track_count'] = $album['track_count'] ?: count($album['tracks']);
        return $album;
    }

    public function track(string $id): ?array
    {
        $json = $this->getJson(self::BASE."/track/{$id}");
        if (! $json || isset($json['error'])) return null;
        $track = $this->mapTrack($json);
        if ($track) {
            $track['date'] = $json['release_date'] ?? ($json['album']['release_date'] ?? null);
            $track['year'] = Normalizer::year($track['date']);
            $track['artists'] = array_values(array_unique(array_filter(array_column($json['contributors'] ?? [], 'name')))) ?: $track['artists'];
        }
        return $track;
    }

    public function artist(string $id): ?array
    {
        $json = $this->getJson(self::BASE."/artist/{$id}");
        return ($json && ! isset($json['error'])) ? $this->mapArtist($json) : null;
    }

    public function artistAlbums(string $id, int $limit = 60): array
    {
        $json = $this->getJson(self::BASE."/artist/{$id}/albums", ['limit' => $limit]);
        return array_values(array_filter(array_map(fn ($r) => $this->mapAlbum($r + ['artist' => ['id' => $id]]), $json['data'] ?? [])));
    }

    public function artistTopTracks(string $id, int $limit = 10): array
    {
        $json = $this->getJson(self::BASE."/artist/{$id}/top", ['limit' => $limit]);
        return array_values(array_filter(array_map(fn ($r) => $this->mapTrack($r), $json['data'] ?? [])));
    }

    /** Gêneros do Deezer (nome localizado pelo IP/idioma da requisição). */
    public function genres(): array
    {
        return Cache::remember('music:deezer:genres', 60 * 60 * 24 * 7, function () {
            $json = $this->getJson(self::BASE.'/genre');
            return collect($json['data'] ?? [])->filter(fn ($g) => $g['id'] > 0)
                ->map(fn ($g) => ['id' => (int) $g['id'], 'name' => $g['name']])->values()->all();
        });
    }

    /** @return array{albums:array,tracks:array,artists:array} paradas do Deezer por gênero (0 = geral). */
    public function chart(int $genre = 0, int $limit = 24): array
    {
        $this->guard(3);
        $responses = \Illuminate\Support\Facades\Http::pool(fn (Pool $pool) => [
            $pool->as('albums')->acceptJson()->timeout(8)->get(self::BASE."/chart/{$genre}/albums", ['limit' => $limit]),
            $pool->as('tracks')->acceptJson()->timeout(8)->get(self::BASE."/chart/{$genre}/tracks", ['limit' => $limit]),
            $pool->as('artists')->acceptJson()->timeout(8)->get(self::BASE."/chart/{$genre}/artists", ['limit' => $limit]),
        ]);
        $albums = $this->read($responses['albums'])['data'] ?? [];
        $tracks = $this->read($responses['tracks'])['data'] ?? [];
        $artists = $this->read($responses['artists'])['data'] ?? [];
        return [
            'albums' => array_values(array_filter(array_map(fn ($r) => $this->mapAlbum($r), $albums))),
            'tracks' => array_values(array_filter(array_map(fn ($r) => $this->mapTrack($r), $tracks))),
            'artists' => array_values(array_filter(array_map(fn ($r) => $this->mapArtist($r), $artists))),
        ];
    }

    /** Álbuns em alta somando vários gêneros (ex.: gêneros brasileiros), em paralelo. */
    public function chartAlbums(array $genres, int $limit = 12): array
    {
        $this->guard(count($genres));
        $responses = \Illuminate\Support\Facades\Http::pool(fn (Pool $pool) => collect($genres)->map(
            fn ($g) => $pool->as((string) $g)->acceptJson()->timeout(8)->get(self::BASE."/chart/{$g}/albums", ['limit' => $limit])
        )->all());
        $lists = [];
        foreach ($genres as $g) {
            try {
                $lists[] = array_values(array_filter(array_map(fn ($r) => $this->mapAlbum($r), $this->read($responses[(string) $g])['data'] ?? [])));
            } catch (\App\Services\Music\ProviderUnavailable) {
            }
        }
        // Intercala para misturar gêneros (round-robin).
        $out = [];
        for ($i = 0; $i < $limit; $i++) foreach ($lists as $list) if (isset($list[$i])) $out[] = $list[$i];
        return $out;
    }

    /** Datas de lançamento (detalhe leve) para vários álbuns de uma vez. */
    public function albumDates(array $ids): array
    {
        if (! $ids) return [];
        $this->guard(count($ids));
        $responses = \Illuminate\Support\Facades\Http::pool(fn (Pool $pool) => collect($ids)->map(
            fn ($id) => $pool->as((string) $id)->acceptJson()->timeout(6)->get(self::BASE."/album/{$id}")
        )->all());
        $dates = [];
        foreach ($ids as $id) {
            $r = $responses[(string) $id] ?? null;
            if ($r instanceof \Illuminate\Http\Client\Response && $r->successful()) $dates[$id] = $r->json('release_date');
        }
        return $dates;
    }

    // ---------------------------------------------------------------- mapeamento

    private function image(?string $url): ?string
    {
        return ($url && ! str_contains($url, '/cover//') && ! str_contains($url, '/artist//')) ? $url : null;
    }

    private function mapArtist(array $r): ?array
    {
        if (empty($r['id']) || empty($r['name'])) return null;
        return [
            'kind' => 'artist', 'source' => 'deezer', 'id' => (string) $r['id'], 'name' => $r['name'],
            'image' => $this->image($r['picture_xl'] ?? $r['picture_big'] ?? null), 'url' => $r['link'] ?? null, 'genres' => [],
        ];
    }

    private function mapAlbum(array $r): ?array
    {
        if (empty($r['id']) || empty($r['title'])) return null;
        $date = $r['release_date'] ?? null;
        return [
            'kind' => 'album', 'source' => 'deezer', 'id' => (string) $r['id'], 'title' => $r['title'],
            'artist' => $r['artist']['name'] ?? null,
            'artists' => array_values(array_filter([$r['artist']['name'] ?? null])),
            'artist_id' => isset($r['artist']['id']) ? (string) $r['artist']['id'] : null,
            'cover' => $this->image($r['cover_xl'] ?? $r['cover_big'] ?? null),
            'date' => $date, 'year' => Normalizer::year($date),
            'type' => Normalizer::releaseType($r['record_type'] ?? null, $r['title']),
            'track_count' => $r['nb_tracks'] ?? null, 'url' => $r['link'] ?? null,
            'explicit' => (bool) ($r['explicit_lyrics'] ?? false), 'genres' => [], 'upc' => null, 'label' => null,
            'duration_ms' => null, 'tracks' => [],
        ];
    }

    private function mapTrack(array $r): ?array
    {
        if (empty($r['id']) || empty($r['title'])) return null;
        $album = $r['album'] ?? [];
        return [
            'kind' => 'track', 'source' => 'deezer', 'id' => (string) $r['id'], 'title' => $r['title'],
            'artist' => $r['artist']['name'] ?? null,
            'artists' => array_values(array_filter([$r['artist']['name'] ?? null])),
            'artist_id' => isset($r['artist']['id']) ? (string) $r['artist']['id'] : null,
            'album' => $album['title'] ?? null, 'album_id' => isset($album['id']) ? (string) $album['id'] : null,
            'cover' => $this->image($album['cover_xl'] ?? $album['cover_big'] ?? null),
            'duration_ms' => isset($r['duration']) ? (int) $r['duration'] * 1000 : null,
            'track_number' => $r['track_position'] ?? null, 'disc_number' => $r['disk_number'] ?? 1,
            'preview' => ($r['preview'] ?? null) ?: null, 'isrc' => $r['isrc'] ?? null, 'url' => $r['link'] ?? null,
            'explicit' => (bool) ($r['explicit_lyrics'] ?? false), 'year' => null,
        ];
    }
}
