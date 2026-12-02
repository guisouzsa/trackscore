<?php

namespace App\Services\Music\Providers;

use App\Support\Music\Normalizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Spotify Web API (client credentials). OPCIONAL: só ativa com SPOTIFY_CLIENT_ID/SECRET.
 * Atenção: desde fev/2026 apps em modo de desenvolvimento exigem dono Premium e limitam usuários;
 * por isso o Spotify não é a fonte principal. NÃO verificado com credenciais reais neste projeto.
 */
class SpotifyProvider extends Provider
{
    private const BASE = 'https://api.spotify.com/v1';

    public function name(): string { return 'spotify'; }

    private function token(): string
    {
        return Cache::remember('music:spotify:token', 3000, function () {
            $this->guard();
            $response = Http::asForm()->timeout(6)
                ->withBasicAuth((string) config('music.providers.spotify.client_id'), (string) config('music.providers.spotify.client_secret'))
                ->post('https://accounts.spotify.com/api/token', ['grant_type' => 'client_credentials']);
            if (! $response->successful() || ! $response->json('access_token')) {
                $this->fail('erro de autenticação (HTTP '.$response->status().')');
            }
            return $response->json('access_token');
        });
    }

    protected function spotify(string $path, array $query = []): ?array
    {
        $this->guard();
        try {
            $response = $this->client()->withToken($this->token())->get(self::BASE.$path, $query);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $this->fail('indisponível', $e);
        }
        if ($response->status() === 401) Cache::forget('music:spotify:token');
        return $this->read($response);
    }

    public function search(string $query, array $types = ['artist', 'album', 'track'], int $limit = 8): array
    {
        $json = $this->spotify('/search', ['q' => $query, 'type' => implode(',', $types), 'limit' => min($limit, 10), 'market' => config('music.country', 'BR')]) ?? [];
        return [
            'artists' => array_values(array_filter(array_map(fn ($r) => $this->mapArtist($r), $json['artists']['items'] ?? []))),
            'albums' => array_values(array_filter(array_map(fn ($r) => $this->mapAlbum($r), $json['albums']['items'] ?? []))),
            'tracks' => array_values(array_filter(array_map(fn ($r) => $this->mapTrack($r), $json['tracks']['items'] ?? []))),
        ];
    }

    public function album(string $id): ?array
    {
        $json = $this->spotify("/albums/{$id}", ['market' => config('music.country', 'BR')]);
        $album = $json ? $this->mapAlbum($json) : null;
        if (! $album) return null;
        $album['upc'] = $json['external_ids']['upc'] ?? null;
        $album['label'] = $json['label'] ?? null;
        $album['genres'] = $json['genres'] ?? [];
        $album['tracks'] = array_values(array_filter(array_map(function ($t) use ($album) {
            $track = $this->mapTrack($t + ['album' => ['id' => $album['id'], 'name' => $album['title'], 'images' => [['url' => $album['cover']]]]]);
            return $track;
        }, $json['tracks']['items'] ?? [])));
        $album['duration_ms'] = array_sum(array_column($album['tracks'], 'duration_ms')) ?: null;
        return $album;
    }

    private function mapArtist(array $r): ?array
    {
        if (empty($r['id']) || empty($r['name'])) return null;
        return ['kind' => 'artist', 'source' => 'spotify', 'id' => $r['id'], 'name' => $r['name'],
            'image' => $r['images'][0]['url'] ?? null, 'url' => $r['external_urls']['spotify'] ?? null, 'genres' => $r['genres'] ?? []];
    }

    private function mapAlbum(array $r): ?array
    {
        if (empty($r['id']) || empty($r['name'])) return null;
        $names = array_column($r['artists'] ?? [], 'name');
        $date = $r['release_date'] ?? null;
        return ['kind' => 'album', 'source' => 'spotify', 'id' => $r['id'], 'title' => $r['name'],
            'artist' => $names[0] ?? null, 'artists' => $names, 'artist_id' => $r['artists'][0]['id'] ?? null,
            'cover' => $r['images'][0]['url'] ?? null, 'date' => $date, 'year' => Normalizer::year($date),
            'type' => Normalizer::releaseType($r['album_type'] ?? null, $r['name']), 'track_count' => $r['total_tracks'] ?? null,
            'url' => $r['external_urls']['spotify'] ?? null, 'explicit' => false, 'genres' => [], 'upc' => null,
            'label' => null, 'duration_ms' => null, 'tracks' => []];
    }

    private function mapTrack(array $r): ?array
    {
        if (empty($r['id']) || empty($r['name'])) return null;
        $names = array_column($r['artists'] ?? [], 'name');
        $album = $r['album'] ?? [];
        return ['kind' => 'track', 'source' => 'spotify', 'id' => $r['id'], 'title' => $r['name'],
            'artist' => $names[0] ?? null, 'artists' => $names, 'artist_id' => $r['artists'][0]['id'] ?? null,
            'album' => $album['name'] ?? null, 'album_id' => $album['id'] ?? null, 'cover' => $album['images'][0]['url'] ?? null,
            'duration_ms' => $r['duration_ms'] ?? null, 'track_number' => $r['track_number'] ?? null,
            'disc_number' => $r['disc_number'] ?? 1, 'preview' => $r['preview_url'] ?? null,
            'isrc' => $r['external_ids']['isrc'] ?? null, 'url' => $r['external_urls']['spotify'] ?? null,
            'explicit' => (bool) ($r['explicit'] ?? false), 'year' => Normalizer::year($album['release_date'] ?? null)];
    }
}
