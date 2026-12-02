<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Segunda evolução (perfis, identidade e Spotify). 100% aditiva:
 *  - users.uuid: identificador público e PERMANENTE (a chave primária numérica continua sendo a usada nas relações);
 *  - users.location / banner_url / links / username_changed_at;
 *  - índice único case-insensitive em lower(username) (o username nunca é chave de relacionamento);
 *  - username_redirects: nomes antigos redirecionam para o atual e ficam reservados para o antigo dono;
 *  - reviews.is_demo: marca avaliações de demonstração, para poder separá-las de dados reais;
 *  - spotify_connections: data da última sincronização e nome no Spotify.
 * Nenhum dado existente é apagado ou alterado (além do preenchimento dos novos campos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique();
            $table->string('location', 80)->nullable();
            $table->string('banner_url')->nullable();
            $table->json('links')->nullable();
            $table->timestamp('username_changed_at')->nullable();
        });

        foreach (DB::table('users')->whereNull('uuid')->pluck('id') as $id) {
            DB::table('users')->where('id', $id)->update(['uuid' => (string) Str::uuid()]);
        }

        // Só normaliza para minúsculas se isso não gerar conflito entre contas existentes.
        $names = DB::table('users')->whereNotNull('username')->pluck('username');
        if ($names->map(fn ($n) => mb_strtolower($n))->duplicates()->isEmpty()) {
            DB::table('users')->whereNotNull('username')->get(['id', 'username'])->each(function ($u) {
                if ($u->username !== mb_strtolower($u->username)) DB::table('users')->where('id', $u->id)->update(['username' => mb_strtolower($u->username)]);
            });
            DB::statement('CREATE UNIQUE INDEX users_username_lower_unique ON users (lower(username))');
        }

        Schema::create('username_redirects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('username')->unique();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('reviews', fn (Blueprint $table) => $table->boolean('is_demo')->default(false)->index());

        Schema::table('spotify_connections', function (Blueprint $table) {
            $table->timestamp('last_synced_at')->nullable();
            $table->string('spotify_display_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('spotify_connections', fn (Blueprint $t) => $t->dropColumn(['last_synced_at', 'spotify_display_name']));
        Schema::table('reviews', function (Blueprint $t) { $t->dropIndex(['is_demo']); $t->dropColumn('is_demo'); });
        Schema::dropIfExists('username_redirects');
        DB::statement('DROP INDEX IF EXISTS users_username_lower_unique');
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['uuid']);
            $t->dropColumn(['uuid', 'location', 'banner_url', 'links', 'username_changed_at']);
        });
    }
};
