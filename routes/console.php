<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Retenção das notificações (lidas > 90 dias, qualquer > 365 dias).
Illuminate\Support\Facades\Schedule::command('notifications:prune')->daily();
