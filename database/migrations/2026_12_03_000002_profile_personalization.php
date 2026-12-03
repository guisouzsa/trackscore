<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Personalização do perfil: cor de destaque e enquadramento vertical do banner (aditiva e reversível). */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('accent', 16)->nullable();
            $table->unsignedTinyInteger('banner_position')->default(50);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['accent', 'banner_position']);
        });
    }
};
