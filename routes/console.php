<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Retenção das notificações (lidas > 90 dias, qualquer > 365 dias).
Illuminate\Support\Facades\Schedule::command('notifications:prune')->daily();

// Explorer: mantém o cache e o histórico das paradas externas. A página também revalida ao ser aberta,
// então estes agendamentos só garantem histórico contínuo ("em crescimento") mesmo sem visitas.
Illuminate\Support\Facades\Schedule::command('explorer:refresh')->hourly()->withoutOverlapping();
Illuminate\Support\Facades\Schedule::command('explorer:refresh --category=popular --category=releases --genre=132 --genre=116 --genre=152 --genre=113')->dailyAt('04:10')->withoutOverlapping(); // pop, rap/hip hop, rock, dance
Illuminate\Support\Facades\Schedule::command('explorer:refresh --prune')->weekly();
