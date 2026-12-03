<?php

namespace App\Services\Explorer;

use App\Services\Music\CatalogLookup;
use App\Services\Music\MusicManager;
use App\Services\Music\ProviderUnavailable;
use App\Support\Music\Normalizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Radar global do Explorer. Regras:
 *  - só dados EXTERNOS (Deezer, Apple Music); nunca notas, avaliações, favoritos, listas ou histórico de usuários;
 *  - cada categoria é uma métrica diferente e fica rotulada como tal (ver CATEGORIES);
 *  - leitura nunca espera API externa: devolve o último envelope em cache; a revalidação é feita à parte (refresh);
 *  - uma atualização por grupo/gênero por vez (lock), idempotente, com pausa após falha, e o último dado válido permanece.
 */
class ExplorerFeed
{
    /** group = quem busca na fonte (categorias do mesmo grupo vêm da mesma chamada). */
    public const CATEGORIES = [
        'popular' => ['group' => 'chart', 'genre' => true, 'metric' => 'Mais populares', 'source' => 'Deezer', 'note' => 'Parada de álbuns do Deezer'],
        'plays' => ['group' => 'plays', 'genre' => false, 'metric' => 'Mais ouvidos', 'source' => 'Apple Music', 'note' => 'Álbuns mais reproduzidos no Apple Music Brasil'],
        'rising' => ['group' => 'chart', 'genre' => true, 'metric' => 'Em crescimento', 'source' => 'Deezer', 'note' => 'Quem mais subiu de posição na parada do Deezer', 'derived' => true],
        'releases' => ['group' => 'releases', 'genre' => true, 'metric' => 'Lançamentos recentes', 'source' => 'Deezer', 'note' => 'Lançamentos recentes na parada (datas conferidas na fonte)'],
        'artists' => ['group' => 'chart', 'genre' => true, 'metric' => 'Artistas populares', 'source' => 'Deezer', 'note' => 'Parada de artistas do Deezer'],
        'brazil' => ['group' => 'brazil', 'genre' => false, 'metric' => 'Brasil', 'source' => 'Deezer', 'note' => 'Paradas de MPB, sertanejo, samba/pagode, rap/funk e axé/forró'],
        'tracks' => ['group' => 'chart', 'genre' => true, 'metric' => 'Músicas populares', 'source' => 'Deezer', 'note' => 'Parada de músicas do Deezer'],
    ];

    public function __construct(private MusicManager $music, private AppleCharts $apple, private CatalogLookup $lookup) {}

    public static function categories(): array
    {
        return array_keys(self::CATEGORIES);
    }

    public function supports(string $cat, int $genre): bool
    {
        $def = self::CATEGORIES[$cat] ?? null;
        return $def && ($genre === 0 || $def['genre']);
    }

    private function key(string $cat, int $genre): string
    {
        return "explorer:v1:{$cat}:{$genre}";
    }

    public function read(string $cat, int $genre): ?array
    {
        $env = Cache::get($this->key($cat, $genre));
        if (! is_array($env) || ! isset($env['items'], $env['fetched_at'])) return null;
        if (time() - $env['fetched_at'] > config('music.explorer.keep')) return null;
        return $env;
    }

    public function stateOf(?array $env, string $cat): string
    {
        if (! $env) return 'missing';
        $ttl = config("music.explorer.ttl.{$cat}", 900);
        return time() - $env['fetched_at'] < $ttl ? 'fresh' : 'stale';
    }

    // ------------------------------------------------------------------ leitura (sem rede)

    /**
     * Dados prontos para a tela. Nunca chama APIs externas.
     * @return array{cat:string,state:string,items:array,hash:string,updated:?int,meta:array,note:?string,since:?int}
     */
    public function view(string $cat, int $genre, ?string $type = null): array
    {
        $def = self::CATEGORIES[$cat];
        $note = null; $since = null;
        if ($cat === 'rising') {
            $base = $this->read('popular', $genre);
            $env = $base;
            [$items, $since] = $base ? $this->rising($genre, $base['items']) : [[], null];
            $note = $base && ! $items ? ($since === null ? 'history' : 'steady') : null;
        } else {
            $env = $this->read($cat, $genre);
            $items = $env['items'] ?? [];
        }
        if ($type && in_array($cat, ['popular', 'rising', 'plays', 'releases', 'brazil'], true)) {
            $items = array_values(array_filter($items, fn ($a) => ($a['type'] ?? 'album') === $type));
        }
        $kind = in_array($cat, ['artists'], true) ? 'artist' : ($cat === 'tracks' ? 'track' : 'album');
        $slice = array_slice($items, 0, $cat === 'tracks' ? 10 : ($cat === 'artists' ? 12 : 18));
        $annotated = $this->lookup->annotate($slice, $kind);
        return [
            'cat' => $cat, 'def' => $def, 'state' => $this->stateOf($env, $cat), 'items' => $annotated,
            'hash' => substr(sha1(json_encode(array_map(fn ($i) => [$i['source'], $i['id'], $i['rise'] ?? null], $annotated))), 0, 12),
            'updated' => $env['fetched_at'] ?? null, 'note' => $note, 'since' => $since, 'genre' => $genre, 'type' => $type,
            'unavailable' => ! $this->supports($cat, $genre),
        ];
    }

    // ------------------------------------------------------------------ atualização (rede)

    /**
     * Revalida uma categoria se estiver vencida. Seguro para chamadas simultâneas (várias abas/usuários).
     * @return string refreshed | fresh | busy | backoff | failed | unsupported
     */
    public function refresh(string $cat, int $genre, bool $force = false): string
    {
        if (! $this->supports($cat, $genre)) return 'unsupported';
        $def = self::CATEGORIES[$cat];
        $cat = ($def['derived'] ?? false) ? 'popular' : $cat;
        if (! $force && $this->stateOf($this->read($cat, $genre), $cat) === 'fresh') return 'fresh';

        $group = self::CATEGORIES[$cat]['group'];
        $scope = "{$group}:".($group === 'plays' || $group === 'brazil' ? 0 : $genre);
        if (! $force && Cache::has("explorer:fail:{$scope}")) return 'backoff';

        $lock = Cache::lock("explorer:lock:{$scope}", 30);
        if (! $lock->get()) return 'busy';
        try {
            // outra requisição pode ter atualizado enquanto esperávamos o lock (idempotência)
            if (! $force && $this->stateOf($this->read($cat, $genre), $cat) === 'fresh') return 'fresh';
            try {
                match ($group) {
                    'chart' => $this->fetchChart($genre),
                    'plays' => $this->put('plays', 0, $this->apple->mostPlayedAlbums(30), 'apple'),
                    'brazil' => $this->put('brazil', 0, $this->music->deezer()->chartAlbums([78, 80, 79, 472, 76], 6), 'deezer'),
                    'releases' => $this->fetchReleases($genre),
                };
                Cache::forget("explorer:fail:{$scope}");
                return 'refreshed';
            } catch (ProviderUnavailable $e) {
                Cache::put("explorer:fail:{$scope}", time(), config('music.explorer.backoff'));
                Log::notice("[explorer:{$cat}] fonte indisponível: ".$e->getMessage());
                return 'failed';
            }
        } finally {
            $lock->release();
        }
    }

    private function put(string $cat, int $genre, array $items, string $source): void
    {
        if (! $items) throw new ProviderUnavailable($source, 'resposta vazia'); // vazio não substitui um dado válido
        Cache::put($this->key($cat, $genre), ['items' => array_values($items), 'fetched_at' => time(), 'source' => $source], config('music.explorer.keep'));
    }

    /** Uma chamada ao Deezer abastece popular, artistas e músicas do mesmo gênero. */
    private function fetchChart(int $genre): void
    {
        $chart = $this->music->deezer()->chart($genre, 30);
        if (! $chart['albums'] && ! $chart['artists'] && ! $chart['tracks']) throw new ProviderUnavailable('deezer', 'resposta vazia');
        foreach (['popular' => 'albums', 'artists' => 'artists', 'tracks' => 'tracks'] as $cat => $k) {
            if ($chart[$k]) $this->put($cat, $genre, $chart[$k], 'deezer');
        }
        if ($chart['albums']) $this->snapshot($genre, $chart['albums']);
    }

    private function fetchReleases(int $genre): void
    {
        $base = $this->read('popular', $genre)['items'] ?? null;
        if (! $base) {
            $this->fetchChart($genre);
            $base = $this->read('popular', $genre)['items'] ?? [];
        }
        $ids = array_slice(array_column($base, 'id'), 0, 30);
        // datas de lançamento não mudam: cada álbum é consultado uma única vez (cache longo)
        $dates = []; $missing = [];
        foreach ($ids as $id) {
            $hit = Cache::get("explorer:date:{$id}");
            if ($hit !== null) $dates[$id] = $hit ?: null; else $missing[] = $id;
        }
        if ($missing) {
            $found = $this->music->deezer()->albumDates($missing);
            foreach ($missing as $id) {
                $d = $found[$id] ?? null;
                if ($d !== null) Cache::put("explorer:date:{$id}", $d ?: '', 60 * 60 * 24 * 90);
                $dates[$id] = $d;
            }
        }
        $since = now()->subDays(150)->toDateString();
        $recent = [];
        foreach ($base as $album) {
            $date = $dates[$album['id']] ?? null;
            if ($date && $date >= $since) $recent[] = ['date' => $date, 'year' => Normalizer::year($date)] + $album;
        }
        usort($recent, fn ($a, $b) => strcmp($b['date'], $a['date']));
        $this->put('releases', $genre, $recent ?: [], 'deezer');
    }

    // ------------------------------------------------------------------ histórico e "em crescimento"

    private function snapshot(int $genre, array $albums): void
    {
        $last = DB::table('explorer_snapshots')->where('category', 'popular')->where('scope', (string) $genre)->max('captured_at');
        if ($last && now()->diffInHours(\Illuminate\Support\Carbon::parse($last), true) < config('music.explorer.snapshot_every_hours')) return;
        $rows = [];
        foreach (array_values($albums) as $i => $a) $rows[] = ['id' => $a['id'], 'position' => $i + 1];
        DB::table('explorer_snapshots')->insert(['category' => 'popular', 'scope' => (string) $genre, 'items' => json_encode($rows), 'captured_at' => now()]);
    }

    /**
     * Itens que mais subiram de posição desde um registro anterior da MESMA parada externa.
     * @return array{0:array,1:?int} [itens com 'rise'/'is_new', instante do registro comparado]
     */
    public function rising(int $genre, array $current): array
    {
        $min = config('music.explorer.rising_min_age_hours'); $max = config('music.explorer.rising_max_age_hours');
        $snap = DB::table('explorer_snapshots')->where('category', 'popular')->where('scope', (string) $genre)
            ->where('captured_at', '<=', now()->subHours($min))->where('captured_at', '>=', now()->subHours($max))
            ->orderByDesc('captured_at')->first();
        if (! $snap) return [[], null];
        $before = collect(json_decode($snap->items, true) ?: [])->pluck('position', 'id');
        $out = [];
        foreach (array_values($current) as $i => $a) {
            $pos = $i + 1; $prev = $before[$a['id']] ?? null;
            if ($prev === null) { $out[] = $a + ['rise' => null, 'is_new' => true, '_pos' => $pos]; continue; }
            if ($prev - $pos >= 3) $out[] = $a + ['rise' => $prev - $pos, 'is_new' => false, '_pos' => $pos];
        }
        usort($out, fn ($x, $y) => ($y['rise'] ?? 0) <=> ($x['rise'] ?? 0) ?: $x['_pos'] <=> $y['_pos']);
        return [array_slice($out, 0, 12), \Illuminate\Support\Carbon::parse($snap->captured_at)->timestamp];
    }

    public function prune(): int
    {
        return DB::table('explorer_snapshots')->where('captured_at', '<', now()->subDays(config('music.explorer.snapshot_keep_days')))->delete();
    }
}
