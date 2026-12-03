<?php

namespace App\Services\Spotify;

use App\Models\SpotifyConnection;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Conexão OPCIONAL com o Spotify.
 *
 * - OAuth 2.0 Authorization Code com PKCE (S256), tudo no servidor: o navegador nunca vê tokens.
 *   PKCE dispensa o client_secret; o refresh só precisa do client_id (docs oficiais do Spotify).
 * - Scopes mínimos: user-top-read (top artistas/faixas) e user-read-recently-played (histórico recente).
 * - Tokens ficam criptografados no banco (cast "encrypted" em SpotifyConnection).
 * - Só usa dados que a API devolve. NÃO exibe gêneros: o campo `genres` do artista está marcado como depreciado.
 * - Apps em "development mode" exigem dono Premium e no máximo 5 usuários cadastrados; os demais recebem 403.
 */
class SpotifyStats
{
    public const SCOPES = 'user-top-read user-read-recently-played user-read-currently-playing';
    /** Período extra, calculado localmente a partir das reproduções recentes (o Spotify não tem top semanal). */
    public const WEEK = 'week';
    public const RANGES = ['short_term' => 'Últimas 4 semanas', 'medium_term' => 'Últimos 6 meses', 'long_term' => 'Último ano'];
    private const API = 'https://api.spotify.com/v1';
    private const ACCOUNTS = 'https://accounts.spotify.com';

    public function configured(): bool
    {
        return (bool) (config('music.providers.spotify.client_id') && config('music.providers.spotify.redirect_uri'));
    }

    // ---------------------------------------------------------------- OAuth (PKCE)

    /** @return array{url:string,state:string,verifier:string} */
    public function beginAuthorization(): array
    {
        $verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');          // 86 caracteres, dentro de 43–128
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $state = bin2hex(random_bytes(20));
        $url = self::ACCOUNTS.'/authorize?'.http_build_query([
            'client_id' => config('music.providers.spotify.client_id'), 'response_type' => 'code', 'redirect_uri' => config('music.providers.spotify.redirect_uri'),
            'scope' => self::SCOPES, 'state' => $state, 'code_challenge_method' => 'S256', 'code_challenge' => $challenge, 'show_dialog' => 'false',
        ]);
        return ['url' => $url, 'state' => $state, 'verifier' => $verifier];
    }

    public function exchange(User $user, string $code, string $verifier): bool
    {
        try {
            $response = Http::asForm()->timeout(8)->post(self::ACCOUNTS.'/api/token', [
                'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => config('music.providers.spotify.redirect_uri'),
                'client_id' => config('music.providers.spotify.client_id'), 'code_verifier' => $verifier,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('[spotify] troca de código indisponível', ['error' => $e->getMessage()]);
            return false;
        }
        if (! $response->successful() || ! $response->json('access_token')) {
            Log::warning('[spotify] troca de código falhou', ['status' => $response->status(), 'error' => $response->json('error')]);
            return false;
        }
        $token = $response->json('access_token');
        $profile = Http::withToken($token)->timeout(8)->get(self::API.'/me');   // perfil básico: não exige scope extra

        SpotifyConnection::updateOrCreate(['user_id' => $user->id], [
            'access_token' => $token, 'refresh_token' => $response->json('refresh_token'),
            'expires_at' => now()->addSeconds((int) $response->json('expires_in', 3600) - 60), 'scope' => $response->json('scope'),
            'spotify_user_id' => $profile->successful() ? $profile->json('id') : null,
            'spotify_display_name' => $profile->successful() ? ($profile->json('display_name') ?: $profile->json('id')) : null,
            'last_synced_at' => null,
        ]);
        $this->forget($user);
        return true;
    }

    public function disconnect(User $user): void
    {
        $user->spotifyConnection()->delete();
        $this->forget($user);
    }

    public function forget(User $user): void
    {
        Cache::forget($this->cacheKey($user));
    }

    /** Token válido; renova se expirou. null = é preciso reconectar. */
    private function freshToken(SpotifyConnection $connection, bool $force = false): ?string
    {
        if (! $force && $connection->expires_at && $connection->expires_at->isFuture() && $connection->access_token) return $connection->access_token;
        if (! $connection->refresh_token) return null;
        try {
            $response = Http::asForm()->timeout(8)->post(self::ACCOUNTS.'/api/token', [
                'grant_type' => 'refresh_token', 'refresh_token' => $connection->refresh_token, 'client_id' => config('music.providers.spotify.client_id'),
            ]);
        } catch (ConnectionException) {
            return $connection->access_token; // sem rede: tenta o que existe; a chamada seguinte reporta o erro
        }
        if (! $response->successful() || ! $response->json('access_token')) {
            // invalid_grant: o usuário revogou o acesso no Spotify. Guardamos que é preciso reconectar.
            if ($response->status() === 400) $connection->update(['access_token' => '', 'refresh_token' => null, 'expires_at' => now()->subMinute()]);
            Log::info('[spotify] renovação recusada', ['status' => $response->status(), 'error' => $response->json('error')]);
            return null;
        }
        $connection->update([
            'access_token' => $response->json('access_token'),
            // o Spotify pode ou não devolver um novo refresh_token; se não vier, mantém o atual.
            'refresh_token' => $response->json('refresh_token') ?: $connection->refresh_token,
            'expires_at' => now()->addSeconds((int) $response->json('expires_in', 3600) - 60),
        ]);
        return $connection->access_token;
    }

    // ---------------------------------------------------------------- dados

    private function cacheKey(User $user): string { return 'spotify:snapshot:'.$user->id; }

    /**
     * Estatísticas reais da conta conectada (cache de 30 min; $refresh ignora o cache).
     *
     * @return array{error:?string,error_code:?string,synced_at:?string,ranges:array,recent:array,recent_artists:array,recent_tracks:array}|null null = sem conexão
     */
    public function snapshot(User $user, bool $refresh = false): ?array
    {
        $connection = $user->spotifyConnection;
        if (! $connection) return null;
        if ($refresh) $this->forget($user);

        $cached = Cache::get($this->cacheKey($user));
        if ($cached) return $cached;

        $data = $this->fetch($connection);
        // Só guardamos em cache (e marcamos a sincronização) quando deu certo; erro é mostrado, mas refeito na próxima visita.
        if (! $data['error_code']) {
            Cache::put($this->cacheKey($user), $data, 1800);
            $connection->forceFill(['last_synced_at' => now()])->save();
        }
        return $data;
    }

    /**
     * O que a conta está ouvindo agora (cache de 30 s; só resultados bem-sucedidos entram no cache).
     * state: playing | paused | idle | needs_scope (conexão antiga, sem a permissão) | error. null = sem conexão.
     *
     * @return array{state:string,track:?array}|null
     */
    public function nowPlaying(User $user): ?array
    {
        $connection = $user->spotifyConnection;
        if (! $connection) return null;
        if (! str_contains((string) $connection->scope, 'user-read-currently-playing')) return ['state' => 'needs_scope', 'track' => null];

        $key = 'spotify:now:'.$user->id;
        if ($cached = Cache::get($key)) return $cached;

        $token = $this->freshToken($connection);
        if (! $token) return ['state' => 'error', 'track' => null];
        try {
            $res = Http::withToken($token)->timeout(5)->get(self::API.'/me/player/currently-playing', ['additional_types' => 'episode']);
            if ($res->status() === 401 && ($token = $this->freshToken($connection, true))) {
                $res = Http::withToken($token)->timeout(5)->get(self::API.'/me/player/currently-playing', ['additional_types' => 'episode']);
            }
        } catch (\Throwable) {
            return ['state' => 'error', 'track' => null];
        }

        if ($res->status() === 204) $result = ['state' => 'idle', 'track' => null];
        elseif ($res->successful() && ($item = $res->json('item'))) {
            $track = $this->track($item + ['artists' => $item['artists'] ?? [['name' => $item['show']['name'] ?? '']]]);
            if ($track && empty($item['album']['images']) && ! empty($item['images'])) $track['image'] = $item['images'][1]['url'] ?? $item['images'][0]['url'] ?? null;
            $result = $track ? ['state' => $res->json('is_playing') ? 'playing' : 'paused', 'track' => $track] : ['state' => 'idle', 'track' => null];
        } elseif ($res->successful()) $result = ['state' => 'idle', 'track' => null];
        else {
            Log::info('[spotify] now playing falhou', ['status' => $res->status()]);
            return ['state' => $res->status() === 403 ? 'needs_scope' : 'error', 'track' => null];
        }
        Cache::put($key, $result, 30);
        return $result;
    }

    private function fetch(SpotifyConnection $connection): array
    {
        $empty = ['week' => null, 'error' => null, 'error_code' => null, 'synced_at' => null, 'ranges' => [], 'recent' => [], 'recent_artists' => [], 'recent_tracks' => []];
        $token = $this->freshToken($connection);
        if (! $token) return ['error' => 'A conexão com o Spotify expirou ou foi revogada. Conecte novamente.', 'error_code' => 'reauth'] + $empty;

        $responses = $this->requests($token);
        // Um 401 com token "válido" significa que foi revogado antes do vencimento: renova uma vez e repete.
        if (collect($responses)->contains(fn ($r) => $r instanceof Response && $r->status() === 401)) {
            $token = $this->freshToken($connection, true);
            if (! $token) return ['error' => 'A conexão com o Spotify expirou ou foi revogada. Conecte novamente.', 'error_code' => 'reauth'] + $empty;
            $responses = $this->requests($token);
        }

        foreach ($responses as $r) {
            if (! $r instanceof Response) return ['error' => 'Não foi possível falar com o Spotify agora. Tente de novo em instantes.', 'error_code' => 'unavailable'] + $empty;
        }
        $first = collect($responses)->first(fn (Response $r) => ! $r->successful());
        if ($first) {
            [$code, $message] = match ($first->status()) {
                403 => ['forbidden', 'O Spotify recusou o acesso. Em modo de desenvolvimento, só usuários cadastrados no app podem usar a integração.'],
                429 => ['rate_limited', 'O Spotify pediu para aguardar'.($first->header('Retry-After') ? ' '.(int) $first->header('Retry-After').'s' : '').' antes de novas consultas.'],
                401 => ['reauth', 'A conexão com o Spotify expirou. Conecte novamente.'],
                default => ['unavailable', 'O Spotify respondeu com erro ('.$first->status().'). Tente de novo mais tarde.'],
            };
            Log::warning('[spotify] consulta falhou', ['status' => $first->status()]);
            return ['error' => $message, 'error_code' => $code] + $empty;
        }

        $ranges = [];
        foreach (array_keys(self::RANGES) as $range) {
            $ranges[$range] = [
                'artists' => collect($responses["a_$range"]->json('items', []))->map(fn ($a) => $this->artist($a))->filter()->values()->all(),
                'tracks' => collect($responses["t_$range"]->json('items', []))->map(fn ($t) => $this->track($t))->filter()->values()->all(),
            ];
        }
        $recent = collect($responses['recent']->json('items', []))->map(function ($i) {
            $track = $this->track($i['track'] ?? []);
            return $track ? $track + ['played_at' => $i['played_at'] ?? null] : null;
        })->filter()->values();

        return [
            'week' => $this->week($recent),
            'error' => null, 'error_code' => null, 'synced_at' => now()->toIso8601String(), 'ranges' => $ranges, 'recent' => $recent->take(20)->all(),
            // "Mais presentes" calculados sobre as últimas reproduções que a API devolve (no máximo 50), não sobre todo o histórico.
            'recent_artists' => $recent->flatMap(fn ($t) => [$t['artist']])->filter()->countBy()->sortDesc()->take(8)->map(fn ($c, $n) => ['name' => $n, 'count' => $c])->values()->all(),
            'recent_tracks' => $recent->groupBy(fn ($t) => $t['name'].'|'.$t['artist'])->map(fn ($g) => ['name' => $g[0]['name'], 'artist' => $g[0]['artist'], 'image' => $g[0]['image'], 'url' => $g[0]['url'], 'count' => $g->count()])
                ->sortByDesc('count')->take(8)->values()->all(),
        ];
    }

    /**
     * "Semana": reproduções dos últimos 7 dias entre as até 50 que a API devolve.
     * 'partial' = true quando as 50 não alcançam 7 dias para trás (a semana pode ter tido mais reproduções do que as contadas).
     */
    private function week(\Illuminate\Support\Collection $recent): array
    {
        $since = now()->subDays(7);
        $inWeek = $recent->filter(fn ($t) => ! empty($t['played_at']) && \Illuminate\Support\Carbon::parse($t['played_at'])->gte($since))->values();
        $oldest = $recent->last()['played_at'] ?? null;
        return [
            'plays' => $inWeek->count(),
            'partial' => $recent->count() >= 50 && $oldest && \Illuminate\Support\Carbon::parse($oldest)->gte($since),
            'artists' => $inWeek->filter(fn ($t) => $t['artist'])->groupBy('artist')->map(fn ($g, $n) => ['name' => $n, 'count' => $g->count(), 'image' => $g->first()['image']])->sortByDesc('count')->take(10)->values()->all(),
            'tracks' => $inWeek->groupBy(fn ($t) => $t['name'].'|'.$t['artist'])->map(fn ($g) => ['name' => $g[0]['name'], 'artist' => $g[0]['artist'], 'image' => $g[0]['image'], 'url' => $g[0]['url'], 'count' => $g->count()])->sortByDesc('count')->take(10)->values()->all(),
        ];
    }

    /** @return array<string, Response|\Throwable> */
    private function requests(string $token): array
    {
        return Http::pool(function (Pool $pool) use ($token) {
            $reqs = [];
            foreach (array_keys(self::RANGES) as $range) {
                $reqs[] = $pool->as("a_$range")->withToken($token)->timeout(8)->get(self::API.'/me/top/artists', ['limit' => 10, 'time_range' => $range]);
                $reqs[] = $pool->as("t_$range")->withToken($token)->timeout(8)->get(self::API.'/me/top/tracks', ['limit' => 10, 'time_range' => $range]);
            }
            $reqs[] = $pool->as('recent')->withToken($token)->timeout(8)->get(self::API.'/me/player/recently-played', ['limit' => 50]);
            return $reqs;
        });
    }

    private function artist(array $a): ?array
    {
        return empty($a['name']) ? null : ['name' => $a['name'], 'image' => $a['images'][1]['url'] ?? $a['images'][0]['url'] ?? null, 'url' => $a['external_urls']['spotify'] ?? null];
    }

    private function track(array $t): ?array
    {
        return empty($t['name']) ? null : ['name' => $t['name'], 'artist' => $t['artists'][0]['name'] ?? '', 'album' => $t['album']['name'] ?? null,
            'image' => $t['album']['images'][1]['url'] ?? $t['album']['images'][0]['url'] ?? null, 'url' => $t['external_urls']['spotify'] ?? null];
    }
}
