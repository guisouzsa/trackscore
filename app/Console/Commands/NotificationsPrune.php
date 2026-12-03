<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Política de retenção: notificações LIDAS com mais de 90 dias e QUALQUER uma com mais de 365 dias.
 * Nada recente é apagado automaticamente.
 */
class NotificationsPrune extends Command
{
    protected $signature = 'notifications:prune {--read-days=90} {--max-days=365}';
    protected $description = 'Remove notificações antigas (lidas > 90 dias, qualquer > 365 dias).';

    public function handle(): int
    {
        $read = DatabaseNotification::whereNotNull('read_at')->where('created_at', '<', now()->subDays((int) $this->option('read-days')))->delete();
        $old = DatabaseNotification::where('created_at', '<', now()->subDays((int) $this->option('max-days')))->delete();
        $this->info("Removidas: {$read} lidas antigas, {$old} muito antigas.");
        return self::SUCCESS;
    }
}
