<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Garante que a migração de expansão preserva dados antigos e é reversível.
 * Roda sobre o banco de testes (sqlite em memória), nunca sobre o banco real.
 */
class MigrationSafetyTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = '2026_12_02_000001_expand_catalog_and_social';

    public function test_rollback_then_migrate_preserves_data_and_converts_legacy_ratings(): void
    {
        $this->artisan('migrate:rollback', ['--path' => 'database/migrations/'.self::MIGRATION.'.php', '--realpath' => false])->assertExitCode(0);
        $this->assertFalse(Schema::hasTable('library_entries'));
        $this->assertFalse(Schema::hasColumn('reviews', 'legacy_rating'));

        $uid = DB::table('users')->insertGetId(['name' => 'Ana', 'email' => 'ana@x.com', 'password' => 'x', 'created_at' => now(), 'updated_at' => now()]);
        $aid = DB::table('albums')->insertGetId(['title' => 'Antigo (Deluxe Edition)', 'slug' => 'antigo', 'release_type' => 'album', 'created_at' => now(), 'updated_at' => now()]);
        $rid = DB::table('artists')->insertGetId(['name' => 'Velha Banda', 'slug' => 'velha-banda', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('album_artist')->insert(['album_id' => $aid, 'artist_id' => $rid, 'is_primary' => true, 'position' => 0]);
        $reviewBase = ['user_id' => $uid, 'album_id' => $aid, 'created_at' => now(), 'updated_at' => now()];
        $r1 = DB::table('reviews')->insertGetId($reviewBase + ['rating' => 9]);   // escala antiga 0-10

        $this->artisan('migrate')->assertExitCode(0);

        $review = DB::table('reviews')->find($r1);
        $this->assertEquals(4.5, (float) $review->rating);           // 9/2
        $this->assertEquals(9.0, (float) $review->legacy_rating);    // original preservado
        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(1, DB::table('albums')->count());
        $album = DB::table('albums')->find($aid);
        $this->assertSame('deluxe', $album->edition);
        $this->assertNotEmpty($album->dedupe_key);
        $this->assertTrue(Schema::hasTable('library_entries'));
    }
}
