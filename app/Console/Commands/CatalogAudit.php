<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Faz requisições REAIS (uma por fonte) e mostra o que respondeu. Serve para auditar as APIs,
 * não é usado em runtime. Fontes que exigem credenciais ausentes aparecem como "não testado".
 */
class CatalogAudit extends Command
{
    protected $signature = 'catalog:audit {--json : Saída em JSON}';
    protected $description = 'Testa com requisições reais as fontes de dados musicais e relata disponibilidade, latência e campos.';

    public function handle(): int
    {
        $ua = config('services.musicbrainz.user_agent') ?: 'TrackScore/1.0';
        $mbid = null;
        $probes = [
            ['Deezer — busca de álbuns', 'https://api.deezer.com/search/album?q=daft%20punk&limit=3', fn ($j) => isset($j['data'][0]['title']) ? 'ex.: '.$j['data'][0]['title'].' | capa: '.(isset($j['data'][0]['cover_xl']) ? 'sim' : 'não') : null],
            ['Deezer — detalhe do álbum (UPC, gravadora, faixas)', 'https://api.deezer.com/album/302127', fn ($j) => isset($j['title']) ? $j['title'].' | upc='.($j['upc'] ?? '-').' | label='.($j['label'] ?? '-').' | faixas='.($j['nb_tracks'] ?? '?') : null],
            ['iTunes Search — álbuns', 'https://itunes.apple.com/search?term=daft+punk&entity=album&limit=3&country=BR', fn ($j) => isset($j['results'][0]['collectionName']) ? 'ex.: '.$j['results'][0]['collectionName'] : null],
            ['MusicBrainz — release-group', 'https://musicbrainz.org/ws/2/release-group?query=releasegroup:discovery%20AND%20artist:daft%20punk&fmt=json&limit=2', function ($j) use (&$mbid) {
                $mbid = $j['release-groups'][0]['id'] ?? null;
                return isset($j['release-groups'][0]['title']) ? 'ex.: '.$j['release-groups'][0]['title'].' | tipo='.($j['release-groups'][0]['primary-type'] ?? '-') : null;
            }],
            ['ListenBrainz — estatísticas públicas', 'https://api.listenbrainz.org/1/stats/sitewide/artists?count=1&range=year', fn ($j) => isset($j['payload']) ? 'resposta com payload' : null],
            ['Wikidata — busca de entidade', 'https://www.wikidata.org/w/api.php?action=wbsearchentities&search=Daft%20Punk&language=pt&format=json&limit=1', fn ($j) => isset($j['search'][0]['id']) ? 'ex.: '.$j['search'][0]['id'] : null],
            ['Wikipedia (pt) — resumo', 'https://pt.wikipedia.org/api/rest_v1/page/summary/Daft_Punk', fn ($j) => isset($j['extract']) ? 'resumo de '.mb_strlen($j['extract']).' caracteres' : null],
        ];

        $rows = [];
        $probes[] = ['Cover Art Archive — capa por release-group (usa o id achado no MusicBrainz)', fn () => $mbid ? 'https://coverartarchive.org/release-group/'.$mbid : null, fn ($j) => isset($j['images']) ? 'imagens='.count($j['images']) : null];
        foreach ($probes as [$label, $url, $check]) {
            if ($url instanceof \Closure) {
                $url = $url();
                if (! $url) { $rows[] = [$label, 'NÃO TESTADO', '-', '-', 'o MusicBrainz não respondeu, sem id para testar']; continue; }
            }
            $t = microtime(true);
            try {
                $r = Http::acceptJson()->withUserAgent($ua)->timeout(10)->get($url);
                $ms = (int) round((microtime(true) - $t) * 1000);
                $note = $r->successful() ? ($check($r->json() ?? []) ?? 'resposta sem os campos esperados') : 'HTTP '.$r->status();
                $rows[] = [$label, $r->successful() ? 'OK' : 'FALHOU', $r->status(), $ms.' ms', $note];
            } catch (\Throwable $e) {
                $rows[] = [$label, 'FALHOU', '-', (int) round((microtime(true) - $t) * 1000).' ms', class_basename($e)];
            }
            usleep(1_100_000); // respeita ~1 req/s do MusicBrainz e é gentil com as demais
        }

        $spotify = config('music.providers.spotify');
        $rows[] = ['Spotify Web API', ($spotify['enabled'] ?? false) ? 'configurado' : 'NÃO TESTADO', '-', '-', ($spotify['enabled'] ?? false) ? 'use a busca do app para validar' : 'sem SPOTIFY_CLIENT_ID/SECRET'];
        $rows[] = ['Last.fm', 'NÃO TESTADO', '-', '-', 'exige API key (não integrada)'];
        $rows[] = ['Discogs', 'NÃO TESTADO', '-', '-', 'exige token para busca (não integrada)'];

        if ($this->option('json')) {
            $this->line(json_encode(array_map(fn ($r) => array_combine(['source', 'result', 'http', 'latency', 'note'], $r), $rows), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } else {
            $this->table(['Fonte', 'Resultado', 'HTTP', 'Latência', 'Observação'], $rows);
        }
        return self::SUCCESS;
    }
}
