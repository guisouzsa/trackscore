<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * No PostgreSQL varchar(255) é limite real (no SQLite não é). URLs assinadas
 * (ex.: previews do Deezer) passam disso, então estas colunas viram TEXT.
 * Só alarga o tipo: nenhum dado é alterado ou removido.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'users' => ['avatar_url', 'banner_url'],
        'albums' => ['cover_url'],
        'tracks' => ['preview_url', 'cover_url'],
        'artists' => ['image_url'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') return;
        foreach (self::COLUMNS as $table => $cols) {
            foreach ($cols as $col) {
                if (Schema::hasColumn($table, $col)) DB::statement("ALTER TABLE \"{$table}\" ALTER COLUMN \"{$col}\" TYPE text");
            }
        }
    }

    public function down(): void
    {
        // Intencionalmente vazio: reduzir para varchar(255) poderia truncar dados.
    }
};
