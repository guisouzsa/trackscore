<?php

namespace App\Console\Commands;

use App\Services\Explorer\ExplorerFeed;
use Illuminate\Console\Command;

class ExplorerRefresh extends Command
{
    protected $signature = 'explorer:refresh {--category=* : popular, plays, releases, artists, tracks, brazil} {--genre=* : ids de gênero do Deezer (padrão: 0 = geral)} {--force : ignora a validade do cache} {--prune : só remove o histórico antigo}';
    protected $description = 'Atualiza os dados externos do Explorer (e o histórico de paradas usado em "em crescimento").';

    public function handle(ExplorerFeed $feed): int
    {
        if ($this->option('prune')) {
            $this->info('Registros antigos removidos: '.$feed->prune());
            return self::SUCCESS;
        }
        $cats = $this->option('category') ?: ['popular', 'plays', 'releases', 'brazil'];
        $genres = $this->option('genre') ?: [0];
        $failed = 0;
        foreach ($genres as $genre) {
            foreach ($cats as $cat) {
                if (! $feed->supports($cat, (int) $genre)) continue;
                $status = $feed->refresh($cat, (int) $genre, (bool) $this->option('force'));
                $this->line(str_pad("{$cat}/{$genre}", 18).$status);
                if ($status === 'failed') $failed++;
            }
        }
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
