<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->index();
            $table->unsignedSmallInteger('track_number')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('preview_url')->nullable();
            $table->timestamps();
            $table->unique(['album_id', 'track_number']);
        });

        Schema::create('track_artist', function (Blueprint $table) {
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->primary(['track_id', 'artist_id']);
        });

        Schema::create('track_external_identifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->string('source', 40);
            $table->string('external_id');
            $table->string('url')->nullable();
            $table->unique(['source', 'external_id']);
        });

        Schema::create('track_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->decimal('rating', 3, 1);
            $table->text('body')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'track_id']);
            $table->index(['track_id', 'created_at']);
        });

        Schema::create('favorite_tracks', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'track_id']);
        });

        Schema::create('favorite_artists', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'artist_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorite_artists');
        Schema::dropIfExists('favorite_tracks');
        Schema::dropIfExists('track_reviews');
        Schema::dropIfExists('track_external_identifiers');
        Schema::dropIfExists('track_artist');
        Schema::dropIfExists('tracks');
    }
};
