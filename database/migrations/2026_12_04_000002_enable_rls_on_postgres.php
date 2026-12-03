<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Somente PostgreSQL/Supabase: liga Row Level Security em todas as tabelas do schema public.
 *
 * O Supabase expõe o schema public por uma API REST pública (chaves anon/authenticated). Sem RLS,
 * qualquer pessoa com a chave anon poderia ler/gravar as tabelas. Sem nenhuma policy, o RLS bloqueia
 * esses papéis por completo. O Laravel conecta com o papel `postgres` (dono das tabelas), que NÃO é
 * afetado pelo RLS, então o app continua funcionando e o acesso é feito só pelo backend.
 * Em SQLite não faz nada.
 */
return new class extends Migration {
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') return;
        foreach (DB::select("select tablename from pg_tables where schemaname = 'public'") as $t) {
            DB::statement('ALTER TABLE "public"."'.str_replace('"', '""', $t->tablename).'" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') return;
        foreach (DB::select("select tablename from pg_tables where schemaname = 'public'") as $t) {
            DB::statement('ALTER TABLE "public"."'.str_replace('"', '""', $t->tablename).'" DISABLE ROW LEVEL SECURITY');
        }
    }
};
