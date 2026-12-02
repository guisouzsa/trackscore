<?php

namespace App\Services\Spotify;

use App\Models\SpotifyConnection;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Conexão OPCIONAL com Spotify (OAuth no servidor; tokens criptografados no banco, nunca no front-end).
 * Mostra top artistas/faixas REAIS de reprodução, separados das avaliações do TrackScore.
 * Requer SPOTIFY_CLIENT_ID/SECRET/REDIRECT_URI. Não verificado com credenciais reais neste projeto.
 */
class SpotifyStats
{
    public const SCOPES = 'user-top-read';

    public function configured(): bool
    {
        return (bool) (config('music.providers.spotify.client_id') && config('music.providers.spotify.client_secret') && config('music.providers.spotify.redirect_uri'));
    }

    public function authorizeUrl(string $state): string
    {
        return 'https://accounts.spotify.com/authorize?'.http_build_query([
            'client_id' => config('music.providers.spotify.client_id'), 'response_type' => 'code',
            'redirect_uri' => config('music.providers.spotify.redirect_uri'), 'scope' => self::SCOPES, 'state' => $state,
        ]);
    }

    public function exchange(User $user, string $code): bool
    {
        $response = Http::asForm()->timeout(8)
            ->withBasicAuth((string) config('music.providers.spotify.client_id'), (string) config('music.providers.spotify.client_secret'))
            ->post('https://accounts.spotify.com/api/token', ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => config('music.providers.spotify.redirect_uri')]);
        if (! $response->successful()) {
            Log::warning('[spotify] troca de código falhou', ['status' => $response->status()]);
            return false;
        }
        SpotifyConnection::updateOrCreate(['user_id' => $user->id], [
            'access_token' => $response->json('access_token'), 'refresh_token' => $response->json('refresh_token'),
            'expires_at' => now()->addSeconds((int) $response->json('expires_in', 3600) - 60), 'scope' => $response->json('scope'),
        ]);
        return true;
    }

    /** @return array{artists:array,tracks:array}|null null = sem conexão; ['error'=>..] se a API falhar */
    public function forUser(User $user): ?array
    {
        $connection = $user->spotifyConnection;
        if (! $connection) return null;

        return Cache::remember("spotify:top:{$user->id}", 1800, function () use ($connection) {
            $token = $this->freshToken($connection);
            if (! $token) return ['error' => 'A conexão com o Spotify expirou. Conecte novamente.', 'artists' => [], 'tracks' => []];
            $get = fn (string $kind) => Http::withToken($token)->timeout(8)->get("https://api.spotify.com/v1/me/top/{$kind}", ['limit' => 5, 'time_range' => 'medium_term']);
            $artists = $get('artists');
            $tracks = $get('tracks');
            if (! $artists->successful() && ! $tracks->successful()) {
                Log::warning('[spotify] top falhou', ['status' => $artists->status()]);
                return ['error' => 'Não foi possível consultar o Spotify agora.', 'artists' => [], 'tracks' => []];
            }
            return [
                'artists' => collect($artists->json('items', []))->map(fn ($a) => ['name' => $a['name'], 'image' => $a['images'][0]['url'] ?? null, 'url' => $a['external_urls']['spotify'] ?? null])->all(),
                'tracks' => collect($tracks->json('items', []))->map(fn ($t) => ['name' => $t['name'], 'artist' => $t['artists'][0]['name'] ?? '', 'image' => $t['album']['images'][0]['url'] ?? null, 'url' => $t['external_urls']['spotify'] ?? null])->all(),
            ];
        });
    }

    private function freshToken(SpotifyConnection $connection): ?string
    {
        if ($connection->expires_at && $connection->expires_at->isFuture()) return $connection->access_token;
        if (! $connection->refresh_token) return null;
        $response = Http::asForm()->timeout(8)
            ->withBasicAuth((string) config('music.providers.spotify.client_id'), (string) config('music.providers.spotify.client_secret'))
            ->post('https://accounts.spotify.com/api/token', ['grant_type' => 'refresh_token', 'refresh_token' => $connection->refresh_token]);
        if (! $response->successful()) return null;
        $connection->update(['access_token' => $response->json('access_token'), 'refresh_token' => $response->json('refresh_token') ?: $connection->refresh_token,
            'expires_at' => now()->addSeconds((int) $response->json('expires_in', 3600) - 60)]);
        return $connection->access_token;
    }
}
