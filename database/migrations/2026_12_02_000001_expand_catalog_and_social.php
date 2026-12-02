<?php

use App\Support\Music\Normalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migração ADITIVA: não remove tabelas, colunas nem registros existentes.
 * Notas de dados:
 *  - avaliações antigas com nota > 5 (escala 0-10) são convertidas para 0-5 (passos de 0,5)
 *    e o valor original é preservado em reviews.legacy_rating;
 *  - o índice único tracks(album_id, track_number) é substituído por (album_id, disc_number, track_number)
 *    para suportar álbuns com vários discos (a tabela estava vazia na auditoria).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('albums', function (Blueprint $table) {
            $table->string('upc', 32)->nullable()->index();
            $table->string('dedupe_key')->nullable()->index();
            $table->string('edition')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_source', 40)->nullable();
            $table->timestamp('details_synced_at')->nullable();
        });

        Schema::table('artists', function (Blueprint $table) {
            $table->string('image_url')->nullable();
            $table->text('bio')->nullable();
            $table->string('bio_source')->nullable();
            $table->json('genres')->nullable();
            $table->timestamp('details_synced_at')->nullable();
        });

        Schema::create('artist_external_identifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->string('source', 40);
            $table->string('external_id');
            $table->string('url')->nullable();
            $table->unique(['source', 'external_id']);
        });

        Schema::table('tracks', function (Blueprint $table) {
            $table->dropUnique(['album_id', 'track_number']);
        });
        Schema::table('tracks', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique();
            $table->unsignedSmallInteger('disc_number')->default(1);
            $table->string('isrc', 16)->nullable()->index();
            $table->boolean('explicit')->default(false);
            $table->string('cover_url')->nullable();
            $table->unique(['album_id', 'disc_number', 'track_number']);
        });

        Schema::table('favorites', function (Blueprint $table) {
            $table->unsignedTinyInteger('highlight_position')->nullable();
            $table->unique(['user_id', 'highlight_position']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('privacy')->nullable();
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->decimal('legacy_rating', 3, 1)->nullable();
        });
        DB::table('reviews')->where('rating', '>', 5)->update([
            'legacy_rating' => DB::raw('rating'),
            'rating' => DB::raw('ROUND(rating) / 2.0'),
        ]);

        Schema::create('library_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('album_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20); // listened | want | listening | dropped
            $table->timestamps();
            $table->unique(['user_id', 'album_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('track_music_list', function (Blueprint $table) {
            $table->foreignId('music_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->text('note')->nullable();
            $table->primary(['music_list_id', 'track_id']);
        });

        Schema::create('music_list_likes', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('music_list_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'music_list_id']);
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('commentable_type', 40);
            $table->unsignedBigInteger('commentable_id');
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['commentable_type', 'commentable_id', 'created_at']);
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40); // review | track_review | list | favorite
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('search_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('term', 120);
            $table->timestamp('searched_at')->useCurrent();
            $table->unique(['user_id', 'term']);
            $table->index(['user_id', 'searched_at']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('spotify_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('spotify_user_id')->nullable();
            $table->text('access_token');   // criptografado (cast 'encrypted')
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('scope')->nullable();
            $table->timestamps();
        });

        // Backfill da chave de deduplicação dos álbuns já existentes.
        foreach (DB::table('albums')->get(['id', 'title', 'release_type']) as $album) {
            $artist = DB::table('album_artist')->join('artists', 'artists.id', '=', 'album_artist.artist_id')
                ->where('album_id', $album->id)->orderByDesc('is_primary')->orderBy('position')->value('artists.name');
            DB::table('albums')->where('id', $album->id)->update([
                'dedupe_key' => Normalizer::albumKey($album->title, (string) $artist, $album->release_type),
                'edition' => Normalizer::split($album->title)['edition'] ?: null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('spotify_connections');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('search_history');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('music_list_likes');
        Schema::dropIfExists('track_music_list');
        Schema::dropIfExists('library_entries');
        Schema::table('reviews', fn (Blueprint $t) => $t->dropColumn('legacy_rating'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('privacy'));
        Schema::table('favorites', function (Blueprint $t) {
            $t->dropUnique(['user_id', 'highlight_position']);
            $t->dropColumn('highlight_position');
        });
        Schema::table('tracks', function (Blueprint $t) {
            $t->dropUnique(['album_id', 'disc_number', 'track_number']);
            $t->dropUnique(['slug']);
            $t->dropIndex(['isrc']);
            $t->dropColumn(['slug', 'disc_number', 'isrc', 'explicit', 'cover_url']);
        });
        Schema::table('tracks', fn (Blueprint $t) => $t->unique(['album_id', 'track_number']));
        Schema::dropIfExists('artist_external_identifiers');
        Schema::table('artists', fn (Blueprint $t) => $t->dropColumn(['image_url', 'bio', 'bio_source', 'genres', 'details_synced_at']));
        Schema::table('albums', function (Blueprint $t) {
            $t->dropIndex(['upc']);
            $t->dropIndex(['dedupe_key']);
            $t->dropColumn(['upc', 'dedupe_key', 'edition', 'duration_ms', 'description', 'cover_source', 'details_synced_at']);
        });
    }
};
