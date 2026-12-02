<?php

namespace App\Services\Music;

use App\Services\Music\Providers\DeezerProvider;
use App\Services\Music\Providers\ItunesProvider;
use App\Services\Music\Providers\MusicBrainzProvider;
use App\Services\Music\Providers\Provider;
use App\Services\Music\Providers\SpotifyProvider;
use App\Services\Music\Providers\WikipediaProvider;
use App\Support\Music\Normalizer;
use Illuminate\Support\Facades\Cache;

/**
 * Camada única de acesso às fontes musicais: consulta, normaliza, remove duplicatas,
 * aplica cache e cai para fontes de reserva quando as principais falham.
 */
class MusicManager
{
    /** @var array<string,Provider> */
    private array $providers;

    public function __construct(
        DeezerProvider $deezer, ItunesProvider $itunes, MusicBrainzProvider $musicbrainz,
        SpotifyProvider $spotify, public readonly WikipediaProvider $wikipedia,
    ) {
        $this->providers = [
            'deezer' => $deezer, 'spotify' => $spotify, 'itunes' => $itunes, 'musicbrainz' => $musicbrainz,
        ];
    }

    public function provider(string $name): Provider
    {
        return $this->providers[$name] ?? throw new ProviderUnavailable($name, 'fonte desconhecida');
    }

    public function deezer(): DeezerProvider { return $this->providers['deezer']; }
    public function musicbrainz(): MusicBrainzProvider { return $this->providers['musicbrainz']; }

    /** Lista de fontes com seu estado atual (para auditoria/diagnóstico). */
    public function status(): array
    {
        $rows = [];
        foreach ($this->providers + ['wikipedia' => $this->wikipedia] as $name => $provider) {
            $rows[$name] = [
                'enabled' => $provider->enabled(),
                'paused' => Cache::has("music:breaker:{$name}:open"),
            ];
        }
        return $rows;
    }

    // ---------------------------------------------------------------- busca unificada

    /**
     * @return array{artists:array,albums:array,tracks:array,meta:array{sources:array,failed:array,degraded:bool}}
     */
    public function search(string $query, int $limit = 8, array $types = ['artist', 'album', 'track']): array
    {
        $query = trim(preg_replace('/\s+/', ' ', $query));
        $result = ['artists' => [], 'albums' => [], 'tracks' => []];
        $meta = ['sources' => [], 'failed' => [], 'degraded' => false];
        if (mb_strlen($query) < 2) return $result + ['meta' => $meta];

        $collected = [];
        $run = function (string $name) use ($query, $types, $limit, &$collected, &$meta): bool {
            $provider = $this->providers[$name] ?? null;
            if (! $provider || ! $provider->enabled()) return false;
            try {
                $collected[] = $this->cachedSearch($provider, $query, $types, $limit);
                $meta['sources'][] = $name;
                return true;
            } catch (ProviderUnavailable $e) {
                $meta['failed'][$name] = $e->getMessage();
                return false;
            } catch (\Illuminate\Http\Client\StrayRequestException $e) {
                throw $e; // só ocorre em testes (Http::preventStrayRequests): precisa aparecer
            } catch (\Throwable $e) {
                // Resposta inesperada de uma fonte nunca derruba a busca: registra e segue com as demais.
                \Illuminate\Support\Facades\Log::error("[music:{$name}] erro inesperado na busca: ".$e->getMessage());
                $meta['failed'][$name] = 'erro inesperado';
                return false;
            }
        };

        foreach (config('music.search_sources') as $name) $run($name);
        $count = fn () => collect($collected)->sum(fn ($c) => count($c['artists']) + count($c['albums']) + count($c['tracks']));

        // Reserva: só quando as fontes principais falharam ou devolveram muito pouco.
        foreach (config('music.fallback_sources') as $name) {
            if ($count() >= 4 && $meta['sources']) break;
            $meta['degraded'] = true;
            $run($name);
        }
        if (! $meta['sources']) $meta['degraded'] = true;

        foreach (['artists' => 'artist', 'albums' => 'album', 'tracks' => 'track'] as $bucket => $kind) {
            if (! in_array($kind, $types, true)) continue;
            $result[$bucket] = $this->rank($this->merge(array_column($collected, $bucket), $kind), $query, $kind);
        }
        return $result + ['meta' => $meta];
    }

    /** Sugestões rápidas (só Deezer, 3 chamadas em paralelo, cache curto). */
    public function suggest(string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) return ['artists' => [], 'albums' => [], 'tracks' => [], 'degraded' => false];
        try {
            $provider = $this->providers['deezer'];
            $data = Cache::remember('music:suggest:'.sha1(mb_strtolower($query)), config('music.ttl.suggest'),
                fn () => $provider->search($query, ['artist', 'album', 'track'], 4));
            foreach (['artists', 'albums', 'tracks'] as $b) $data[$b] = $this->rank($data[$b], $query, rtrim($b, 's'));
            return $data + ['degraded' => false];
        } catch (ProviderUnavailable) {
            return ['artists' => [], 'albums' => [], 'tracks' => [], 'degraded' => true];
        }
    }

    private function cachedSearch(Provider $provider, string $query, array $types, int $limit): array
    {
        $key = 'music:search:'.$provider->name().':'.sha1(mb_strtolower($query).'|'.implode(',', $types).'|'.$limit);
        if ($hit = Cache::get($key)) return $hit;
        $data = $provider->search($query, $types, $limit);
        $empty = ! ($data['artists'] || $data['albums'] || $data['tracks']);
        Cache::put($key, $data, $empty ? 600 : config('music.ttl.search'));
        return $data;
    }

    // ---------------------------------------------------------------- detalhes

    public function albumDetail(string $source, string $id): ?array
    {
        return $this->cachedDetail("album:{$source}:{$id}", fn () => $this->provider($source)->album($id));
    }

    public function trackDetail(string $source, string $id): ?array
    {
        return $this->cachedDetail("track:{$source}:{$id}", fn () => $this->provider($source)->track($id));
    }

    public function artistDetail(string $source, string $id): ?array
    {
        return $this->cachedDetail("artist:{$source}:{$id}", fn () => $this->provider($source)->artist($id));
    }

    /** Discografia de uma fonte, sem duplicatas de edição idêntica. */
    public function discography(string $source, string $id): array
    {
        $albums = $this->cachedDetail("discography:{$source}:{$id}", fn () => $this->provider($source)->artistAlbums($id, 100)) ?? [];
        return $this->merge([$albums], 'album');
    }

    public function topTracks(string $source, string $id): array
    {
        return $this->cachedDetail("top:{$source}:{$id}", fn () => $this->provider($source)->artistTopTracks($id, 10)) ?? [];
    }

    private function cachedDetail(string $key, \Closure $fetch): ?array
    {
        $key = 'music:detail:'.$key;
        if (($hit = Cache::get($key)) !== null) return $hit;
        $data = $fetch();
        if ($data !== null) Cache::put($key, $data, config('music.ttl.detail'));
        return $data;
    }

    // ---------------------------------------------------------------- descoberta

    public function genres(): array
    {
        try { return $this->deezer()->genres(); } catch (ProviderUnavailable) { return []; }
    }

    /** @return array{albums:array,tracks:array,artists:array} */
    public function chart(int $genre = 0): array
    {
        try {
            return Cache::remember("music:chart:{$genre}", config('music.ttl.chart'), fn () => $this->deezer()->chart($genre, 30));
        } catch (ProviderUnavailable) {
            return ['albums' => [], 'tracks' => [], 'artists' => []];
        }
    }

    /** Álbuns em alta no Brasil (MPB, Sertanejo, Samba/Pagode, Rap/Funk BR, Axé/Forró). */
    public function brazilianAlbums(int $limit = 18): array
    {
        try {
            return Cache::remember('music:chart:br', config('music.ttl.chart'),
                fn () => $this->deezer()->chartAlbums([78, 80, 79, 472, 76], 6));
        } catch (ProviderUnavailable) {
            return [];
        }
    }

    /** Álbuns das paradas lançados nos últimos $days dias (datas verificadas no detalhe do Deezer). */
    public function recentReleases(int $genre = 0, int $days = 150, int $limit = 18): array
    {
        return Cache::remember("music:recent:{$genre}:{$days}", config('music.ttl.chart'), function () use ($genre, $days, $limit) {
            try {
                $albums = $this->chart($genre)['albums'];
                $ids = array_slice(array_column($albums, 'id'), 0, 30);
                $dates = $this->deezer()->albumDates($ids);
            } catch (ProviderUnavailable) {
                return [];
            }
            $since = now()->subDays($days)->toDateString();
            $recent = [];
            foreach ($albums as $album) {
                $date = $dates[$album['id']] ?? null;
                if ($date && $date >= $since) $recent[] = ['date' => $date, 'year' => Normalizer::year($date)] + $album;
            }
            usort($recent, fn ($a, $b) => strcmp($b['date'], $a['date']));
            return array_slice($recent, 0, $limit);
        });
    }

    // ---------------------------------------------------------------- mesclagem / ranking

    public static function itemKey(array $item): string
    {
        return match ($item['kind']) {
            'artist' => Normalizer::plain($item['name']),
            'album' => Normalizer::albumKey($item['title'], $item['artist'] ?? '', $item['type'] ?? null),
            'track' => Normalizer::plain(Normalizer::split($item['title'])['base']).'~'.Normalizer::plain($item['artist'] ?? '')
                .'~'.Normalizer::split($item['title'])['edition'],
        };
    }

    /** Une listas de várias fontes preservando a ordem e preenchendo campos ausentes. */
    public function merge(array $lists, string $kind): array
    {
        $merged = [];
        foreach ($lists as $list) {
            foreach ($list as $item) {
                $key = self::itemKey($item);
                if (! isset($merged[$key])) {
                    $item['alt'] = [$item['source'] => $item['id']];
                    $item['sources'] = [$item['source']];
                    $merged[$key] = $item;
                    continue;
                }
                $base = &$merged[$key];
                foreach ($item as $field => $value) {
                    if (in_array($field, ['source', 'id', 'alt', 'sources'], true)) continue;
                    if (($base[$field] ?? null) === null || $base[$field] === '' || $base[$field] === []) $base[$field] = $value;
                }
                $base['alt'][$item['source']] ??= $item['id'];
                if (! in_array($item['source'], $base['sources'], true)) $base['sources'][] = $item['source'];
                unset($base);
            }
        }
        return array_values($merged);
    }

    private function rank(array $items, string $query, string $kind): array
    {
        $q = Normalizer::plain($query);
        $score = function (array $item) use ($q, $kind): int {
            $name = Normalizer::plain($kind === 'artist' ? $item['name'] : $item['title']);
            $artist = Normalizer::plain($item['artist'] ?? '');
            $s = 0;
            if ($name === $q) $s += 4; elseif (str_starts_with($name, $q)) $s += 3; elseif (str_contains($name, $q)) $s += 2;
            if ($kind !== 'artist' && $artist !== '' && str_contains($q, $artist)) $s += 1;
            if (! empty($item['cover']) || ! empty($item['image'])) $s += 0;
            return $s;
        };
        $indexed = array_map(fn ($item, $i) => [$score($item), $i, $item], $items, array_keys($items));
        usort($indexed, fn ($a, $b) => $b[0] <=> $a[0] ?: $a[1] <=> $b[1]);
        return array_column($indexed, 2);
    }
}
