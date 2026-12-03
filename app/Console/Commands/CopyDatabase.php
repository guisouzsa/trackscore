<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copia os dados de uma conexão para outra (ex.: SQLite local → PostgreSQL/Supabase).
 * Seguro por desenho: NUNCA altera a origem, recusa gravar se alguma tabela de destino já tiver dados,
 * roda tudo em uma transação e confere as contagens no fim. O schema do destino deve existir (php artisan migrate).
 */
class CopyDatabase extends Command
{
    protected $signature = 'trackscore:copy-data {--from=sqlite : Conexão de origem} {--to=pgsql : Conexão de destino} {--dry-run : Só mostra o que seria copiado}';
    protected $description = 'Copia todos os dados da conexão de origem para a de destino (destino precisa estar vazio).';

    /** Tabelas efêmeras/técnicas que não são copiadas. */
    private const SKIP = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    public function handle(): int
    {
        $from = (string) $this->option('from');
        $to = (string) $this->option('to');
        if ($from === $to) return $this->abort('Origem e destino são a mesma conexão.');

        try {
            DB::connection($from)->getPdo();
            DB::connection($to)->getPdo();
        } catch (\Throwable $e) {
            return $this->abort('Não foi possível conectar: '.class_basename($e).'. Confira as variáveis DB_* do destino.');
        }

        $src = Schema::connection($from);
        $dst = Schema::connection($to);
        $tables = collect($src->getTableListing(schema: null, schemaQualified: false))->reject(fn ($t) => in_array($t, self::SKIP, true) || str_starts_with($t, 'sqlite_'))->values();

        $missing = $tables->reject(fn ($t) => $dst->hasTable($t));
        if ($missing->isNotEmpty()) return $this->abort('O destino não tem estas tabelas (rode "php artisan migrate --database='.$to.'"): '.$missing->implode(', '));

        $filled = $tables->filter(fn ($t) => DB::connection($to)->table($t)->exists());
        if ($filled->isNotEmpty()) return $this->abort('O destino já tem dados em: '.$filled->implode(', ').'. Nada foi copiado.');

        $ordered = $this->order($tables, $src);
        $counts = [];
        foreach ($ordered as $t) $counts[$t] = DB::connection($from)->table($t)->count();
        $this->table(['Tabela', 'Linhas'], collect($counts)->map(fn ($c, $t) => [$t, $c])->values()->all());
        if ($this->option('dry-run')) { $this->info('Dry-run: nada foi gravado.'); return self::SUCCESS; }

        $dstConn = DB::connection($to);
        $dstConn->transaction(function () use ($ordered, $from, $to, $dst, $dstConn) {
            foreach ($ordered as $t) {
                $types = collect($dst->getColumns($t))->mapWithKeys(fn ($c) => [$c['name'] => strtolower($c['type_name'] ?? $c['type'] ?? '')]);
                DB::connection($from)->table($t)->orderBy($this->orderColumn($t, $types->keys()->all()))->chunk(500, function ($rows) use ($t, $types, $dstConn) {
                    $batch = $rows->map(function ($row) use ($types) {
                        $out = [];
                        foreach ((array) $row as $col => $val) {
                            if (! $types->has($col)) continue;                       // coluna que não existe no destino
                            $out[$col] = ($val !== null && in_array($types[$col], ['bool', 'boolean'], true)) ? (bool) $val : $val;
                        }
                        return $out;
                    })->all();
                    if ($batch) $dstConn->table($t)->insert($batch);
                });
                if ($dstConn->getDriverName() === 'pgsql' && $types->has('id') && $this->isInteger($types['id'])) {
                    $dstConn->statement("select setval(pg_get_serial_sequence('\"{$t}\"', 'id'), greatest(coalesce((select max(id) from \"{$t}\"), 1), 1), (select count(*) > 0 from \"{$t}\"))");
                }
            }
        });

        $bad = [];
        foreach ($counts as $t => $n) {
            $got = DB::connection($to)->table($t)->count();
            if ($got !== $n) $bad[] = "$t (origem $n, destino $got)";
        }
        if ($bad) return $this->abort('Contagens diferentes: '.implode('; ', $bad));
        $this->info('Cópia concluída e conferida: '.array_sum($counts).' linhas em '.count($counts).' tabelas. A origem não foi alterada.');
        return self::SUCCESS;
    }

    private function abort(string $message): int
    {
        $this->error($message);
        return self::FAILURE;
    }

    private function isInteger(string $type): bool
    {
        return in_array($type, ['int', 'int4', 'int8', 'integer', 'bigint', 'smallint', 'serial', 'bigserial'], true);
    }

    private function orderColumn(string $table, array $columns): string
    {
        return in_array('id', $columns, true) ? 'id' : $columns[0];
    }

    /** Ordena por dependência (pais antes dos filhos) usando as chaves estrangeiras da origem. */
    private function order($tables, $src): array
    {
        $deps = [];
        foreach ($tables as $t) {
            $deps[$t] = collect($src->getForeignKeys($t))->pluck('foreign_table')->unique()->reject(fn ($d) => $d === $t || ! $tables->contains($d))->values()->all();
        }
        $done = [];
        $left = $tables->all();
        while ($left) {
            $progress = false;
            foreach ($left as $i => $t) {
                if (! array_diff($deps[$t], $done)) { $done[] = $t; unset($left[$i]); $progress = true; }
            }
            if (! $progress) { $done = array_merge($done, array_values($left)); break; } // ciclo: mantém a ordem original
        }
        return $done;
    }
}
