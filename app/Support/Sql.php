<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Trechos de SQL que mudam entre SQLite (dev/testes) e PostgreSQL (Supabase).
 * Só recebem nomes de coluna/caminho fixos do código (nunca entrada do usuário).
 */
class Sql
{
    private static function pgsql(): bool
    {
        return DB::connection()->getDriverName() === 'pgsql';
    }

    /** Ano (texto, ex.: "2026") de uma coluna de data. */
    public static function year(string $column): string
    {
        return self::pgsql() ? "to_char($column, 'YYYY')" : "strftime('%Y', $column)";
    }

    /** Ano-mês (texto, ex.: "2026-12") de uma coluna de data. */
    public static function yearMonth(string $column): string
    {
        return self::pgsql() ? "to_char($column, 'YYYY-MM')" : "strftime('%Y-%m', $column)";
    }

    /** Valor (texto) de uma chave de um JSON guardado em coluna text (ex.: notifications.data). */
    public static function jsonText(string $column, string $key): string
    {
        return self::pgsql() ? "($column::jsonb ->> '$key')" : "json_extract($column, '$.$key')";
    }
}
