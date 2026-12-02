<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique();
            $table->string('display_name')->nullable();
            $table->text('bio')->nullable();
            $table->string('avatar_url')->nullable();
            $table->boolean('is_private')->default(false);
        });

        Schema::create('artists', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('slug')->unique();
            $table->string('country', 2)->nullable()->index();
            $table->timestamps();
        });

        Schema::create('albums', function (Blueprint $table) {
            $table->id();
            $table->string('title')->index();
            $table->string('slug')->unique();
            $table->string('release_type')->default('album')->index();
            $table->date('release_date')->nullable();
            $table->unsignedSmallInteger('release_year')->nullable()->index();
            $table->unsignedSmallInteger('track_count')->nullable();
            $table->string('label')->nullable();
            $table->string('country', 2)->nullable()->index();
            $table->string('cover_url')->nullable();
            $table->json('reference_links')->nullable();
            $table->timestamps();
        });

        Schema::create('album_artist', function (Blueprint $table) {
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['album_id', 'artist_id']);
        });

        Schema::create('genres', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
        });

        Schema::create('album_genre', function (Blueprint $table) {
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->primary(['album_id', 'genre_id']);
        });

        Schema::create('external_identifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->string('source', 40);
            $table->string('external_id');
            $table->string('url')->nullable();
            $table->unique(['source', 'external_id']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->decimal('rating', 3, 1);
            $table->text('body')->nullable();
            $table->boolean('contains_spoilers')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'album_id']);
            $table->index(['album_id', 'created_at']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'album_id']);
        });

        Schema::create('music_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(true)->index();
            $table->string('cover_url')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'slug']);
        });

        Schema::create('album_music_list', function (Blueprint $table) {
            $table->foreignId('music_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->text('note')->nullable();
            $table->primary(['music_list_id', 'album_id']);
            $table->index(['music_list_id', 'position']);
        });

        Schema::create('follows', function (Blueprint $table) {
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('followed_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['follower_id', 'followed_id']);
        });

        Schema::create('review_likes', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'review_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_likes');
        Schema::dropIfExists('follows');
        Schema::dropIfExists('album_music_list');
        Schema::dropIfExists('music_lists');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('external_identifiers');
        Schema::dropIfExists('album_genre');
        Schema::dropIfExists('genres');
        Schema::dropIfExists('album_artist');
        Schema::dropIfExists('albums');
        Schema::dropIfExists('artists');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['username','display_name','bio','avatar_url','is_private']));
    }
};
