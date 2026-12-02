<?php

namespace App\Services\Music\Providers;

use App\Services\Music\ProviderUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Base de todas as fontes musicais: timeout, limite de requisições, circuit breaker e log de falhas.
 *
 * Formatos normalizados (arrays) devolvidos pelas fontes:
 *  artist: kind,source,id,name,image,url,genres[]
 *  album : kind,source,id,title,artist,artists[],artist_id,cover,year,date,type,track_count,url,explicit,
 *          genres[],upc,label,duration_ms,tracks[]
 *  track : kind,source,id,title,artist,artists[],artist_id,album,album_id,cover,duration_ms,track_number,
 *          disc_number,preview,isrc,url,explicit,year
 */
abstract class Provider
{
    abstract public function name(): string;

    public function enabled(): bool
    {
        return (bool) config("music.providers.{$this->name()}.enabled");
    }

    /** Busca por tipos: retorna ['artists'=>[], 'albums'=>[], 'tracks'=>[]] */
    public function search(string $query, array $types = ['artist', 'album', 'track'], int $limit = 8): array
    {
        return ['artists' => [], 'albums' => [], 'tracks' => []];
    }

    public function album(string $id): ?array { return null; }
    public function track(string $id): ?array { return null; }
    public function artist(string $id): ?array { return null; }
    public function artistAlbums(string $id, int $limit = 60): array { return []; }
    public function artistTopTracks(string $id, int $limit = 10): array { return []; }

    // ---------------------------------------------------------------- infraestrutura

    protected function client(): PendingRequest
    {
        return Http::acceptJson()
            ->withUserAgent(config('services.musicbrainz.user_agent'))
            ->timeout((int) config("music.providers.{$this->name()}.timeout", 6))
            ->connectTimeout(4);
    }

    protected function guard(int $calls = 1): void
    {
        $name = $this->name();
        if (! $this->enabled()) throw new ProviderUnavailable($name, 'desativado');
        if (Cache::has("music:breaker:{$name}:open")) throw new ProviderUnavailable($name, 'em pausa após falhas consecutivas');

        $key = "music:rate:{$name}";
        $max = (int) config("music.providers.{$name}.per_minute", 30);
        if (RateLimiter::attempts($key) + $calls > $max) throw new ProviderUnavailable($name, 'limite de requisições local atingido');
        for ($i = 0; $i < $calls; $i++) RateLimiter::hit($key, 60);
    }

    protected function fail(string $reason, ?\Throwable $e = null): never
    {
        $name = $this->name();
        $failuresKey = "music:breaker:{$name}:failures";
        Cache::add($failuresKey, 0, 300);
        $count = Cache::increment($failuresKey);
        if ($count >= (int) config('music.breaker.failures', 3)) {
            Cache::put("music:breaker:{$name}:open", true, (int) config('music.breaker.pause', 120));
            Cache::forget($failuresKey);
        }
        Log::warning("[music:{$name}] falha de integração: {$reason}", ['exception' => $e?->getMessage()]);
        throw new ProviderUnavailable($name, $reason, $e);
    }

    protected function ok(): void
    {
        Cache::forget("music:breaker:{$this->name()}:failures");
    }

    /** GET com tratamento de erro uniforme. 404 => null (recurso inexistente, não é falha da fonte). */
    protected function getJson(string $url, array $query = []): ?array
    {
        $this->guard();
        try {
            $response = $this->client()->get($url, $query);
        } catch (ConnectionException $e) {
            $this->fail('indisponível ('.$e->getMessage().')', $e);
        }
        return $this->read($response);
    }

    protected function read(Response|ConnectionException $response): ?array
    {
        if ($response instanceof ConnectionException) $this->fail('indisponível', $response);
        if ($response->status() === 404) return null;
        if ($response->status() === 401 || $response->status() === 403) $this->fail('erro de autenticação/autorização (HTTP '.$response->status().')');
        if ($response->status() === 429) $this->fail('limite de requisições da fonte (HTTP 429)');
        if (! $response->successful()) $this->fail('HTTP '.$response->status());
        $json = $response->json();
        if (! is_array($json)) $this->fail('resposta inválida');
        $this->ok();
        return $json;
    }
}
