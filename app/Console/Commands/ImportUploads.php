<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserImage;
use Illuminate\Console\Command;

/**
 * Move fotos/banners antigos (arquivos em public/uploads) para o banco. Idempotente; nunca apaga o arquivo.
 * Perfis cujo arquivo não existe nesta máquina são listados e ficam como estão.
 */
class ImportUploads extends Command
{
    protected $signature = 'trackscore:import-uploads';
    protected $description = 'Importa fotos de perfil e banners de public/uploads para o banco de dados.';

    private const MIME = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    public function handle(): int
    {
        $done = 0; $missing = 0;
        foreach (User::query()->where(fn ($q) => $q->where('avatar_url', 'like', '/uploads/%')->orWhere('banner_url', 'like', '/uploads/%'))->get() as $user) {
            foreach (['avatar', 'banner'] as $kind) {
                $url = (string) $user->{$kind.'_url'};
                if (! str_starts_with($url, '/uploads/')) continue;
                $path = public_path(ltrim($url, '/'));
                $mime = self::MIME[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
                if (! $mime || ! is_file($path)) { $this->warn("@{$user->username}: {$kind} não encontrado em disco ({$url})"); $missing++; continue; }
                $user->update([$kind.'_url' => UserImage::store($user->id, $kind, (string) file_get_contents($path), $mime)]);
                $this->info("@{$user->username}: {$kind} importado."); $done++;
            }
        }
        $this->line("Importados: {$done}. Sem arquivo: {$missing}.");
        return self::SUCCESS;
    }
}
