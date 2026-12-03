<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\SocialNotice;
use Illuminate\Console\Command;

/** Aviso real da plataforma, disparado manualmente por quem administra o servidor (nunca automático/fictício). */
class NotificationsAnnounce extends Command
{
    protected $signature = 'notifications:announce {text : Texto do aviso (até 200 caracteres)} {--url=/ : Destino do aviso}';
    protected $description = 'Envia um aviso da plataforma a todos os usuários.';

    public function handle(): int
    {
        $text = trim((string) $this->argument('text'));
        if ($text === '' || mb_strlen($text) > 200) {
            $this->error('Informe um texto de 1 a 200 caracteres.');
            return self::FAILURE;
        }
        $url = (string) $this->option('url');
        if (! str_starts_with($url, '/')) {
            $this->error('A URL deve ser um caminho interno, começando com "/".');
            return self::FAILURE;
        }
        $n = 0;
        User::query()->chunkById(200, function ($users) use ($text, $url, &$n) {
            foreach ($users as $user) {
                $user->notify(new SocialNotice('platform', null, $text, $url, 'plataforma'));
                $n++;
            }
        });
        $this->info("Aviso enviado a {$n} usuário(s).");
        return self::SUCCESS;
    }
}
