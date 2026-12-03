<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Colagens: guardam SÓ referências (ids de álbuns do catálogo) e configurações visuais.
 * Nenhuma capa, imagem ou dado do catálogo é copiado. Aditiva e reversível.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('collages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('slug')->unique();
            $table->string('title', 80);
            $table->string('description', 200)->nullable();
            $table->boolean('is_public')->default(false);
            $table->json('config')->nullable();   // layout, fundo, proporção, espaçamento, textos visíveis...
            $table->json('items')->nullable();    // [{id, x, y, s, r, z}] — id de álbum + posição (modo livre)
            $table->timestamps();
            $table->index(['user_id', 'updated_at']);
        });
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "public"."collages" ENABLE ROW LEVEL SECURITY');   // mesmo padrão das demais tabelas (acesso só pelo backend)
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('collages');
    }
};
