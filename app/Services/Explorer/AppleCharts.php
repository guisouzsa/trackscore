<?php

namespace App\Services\Explorer;

use App\Services\Music\ProviderUnavailable;
use App\Support\Music\Normalizer;
use Illuminate\Support\Facades\Http;

/**
 * "Mais ouvidos" no Apple Music (feed público da Apple, sem chave): álbuns mais reproduzidos no país.
 * Os ids são os mesmos do iTunes, então o item abre pelo fluxo normal de resolução do catálogo.
 */
class AppleCharts
{
    private const BASE = 'https://rss.marketingtools.apple.com/api/v2';

    public function enabled(): bool
    {
        return (bool) config('music.explorer.apple.enabled');
    }

    /** @return array<int,array> álbuns na ordem da parada */
    public function mostPlayedAlbums(int $limit = 30): array
    {
        if (! $this->enabled()) throw new ProviderUnavailable('apple', 'desativada');
        $country = strtolower(config('music.country', 'BR'));
        try {
            $res = Http::acceptJson()->timeout((int) config('music.explorer.apple.timeout', 6))->retry(1, 250, throw: false)
                ->get(self::BASE."/{$country}/music/most-played/{$limit}/albums.json");
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new ProviderUnavailable('apple', 'sem conexão');
        }
        if (! $res->successful()) throw new ProviderUnavailable('apple', 'HTTP '.$res->status());
        $rows = $res->json('feed.results');
        if (! is_array($rows)) throw new ProviderUnavailable('apple', 'resposta inesperada');

        $items = [];
        foreach ($rows as $r) {
            if (empty($r['id']) || empty($r['name']) || empty($r['artistName'])) continue;
            $date = isset($r['releaseDate']) ? substr($r['releaseDate'], 0, 10) : null;
            $items[] = [
                'kind' => 'album', 'source' => 'itunes', 'id' => (string) $r['id'], 'title' => $r['name'],
                'artist' => $r['artistName'], 'artists' => [$r['artistName']],
                'artist_id' => isset($r['artistId']) ? (string) $r['artistId'] : null,
                'cover' => isset($r['artworkUrl100']) ? preg_replace('#/\d+x\d+bb\.(jpg|png)$#', '/600x600bb.$1', $r['artworkUrl100']) : null,
                'date' => $date, 'year' => Normalizer::year($date),
                'type' => Normalizer::releaseType(null, $r['name']),
                'track_count' => null, 'url' => $r['url'] ?? null, 'explicit' => false,
                'genres' => array_values(array_filter(array_map(fn ($g) => $g['name'] ?? null, $r['genres'] ?? []))),
                'upc' => null, 'label' => null, 'duration_ms' => null, 'tracks' => [],
            ];
        }
        return $items;
    }
}
