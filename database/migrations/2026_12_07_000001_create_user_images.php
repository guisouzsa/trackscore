<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Foto de perfil e banner ficam no banco (em base64), não em disco: o disco do Render é efêmero.
 * users.avatar_url / banner_url continuam sendo só uma URL (/midia/...), então todas as telas seguem iguais.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);              // avatar | banner
            $table->string('mime', 40);
            $table->string('checksum', 16);          // versão na URL (cache imutável)
            $table->longText('data');                // base64
            $table->timestamps();
            $table->unique(['user_id', 'kind']);
        });
        if (DB::getDriverName() === 'pgsql') DB::statement('ALTER TABLE "public"."user_images" ENABLE ROW LEVEL SECURITY');
    }

    public function down(): void
    {
        Schema::dropIfExists('user_images');
    }
};
