<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Histórico das paradas EXTERNAS (Deezer) para medir "em crescimento" por movimento de posição.
 * Não guarda nada de usuários, notas ou avaliações; só a posição de itens nas paradas públicas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('explorer_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30);      // popular
            $table->string('scope', 20);         // gênero do Deezer (0 = geral)
            $table->longText('items');           // JSON: [{id, position, item}]
            $table->timestamp('captured_at');
            $table->index(['category', 'scope', 'captured_at']);
        });
        if (DB::getDriverName() === 'pgsql') DB::statement('ALTER TABLE "public"."explorer_snapshots" ENABLE ROW LEVEL SECURITY');
    }

    public function down(): void
    {
        Schema::dropIfExists('explorer_snapshots');
    }
};
