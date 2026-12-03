<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Valida a lógica da cópia (ordem por chaves estrangeiras, conversões, contagens, recusa em destino com dados) usando um segundo SQLite. */
class CopyDatabaseTest extends TestCase
{
    use RefreshDatabase;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = tempnam(sys_get_temp_dir(), 'ts-copy-').'.sqlite';
        touch($this->file);
        config(['database.connections.copytest' => ['driver' => 'sqlite', 'database' => $this->file, 'prefix' => '', 'foreign_key_constraints' => true]]);
        Artisan::call('migrate', ['--database' => 'copytest', '--force' => true]);
    }

    protected function tearDown(): void
    {
        DB::purge('copytest');
        @unlink($this->file);
        parent::tearDown();
    }

    public function test_copies_everything_in_a_safe_order_and_verifies_counts(): void
    {
        $user = User::factory()->create(['username' => 'copiado']);
        $album = $this->makeAlbum('Disco Copiado', 'Banda Copia', 2);
        Review::create(['user_id' => $user->id, 'album_id' => $album->id, 'rating' => 4.5, 'body' => 'Texto da avaliação']);

        $this->artisan('trackscore:copy-data', ['--from' => 'sqlite', '--to' => 'copytest', '--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, DB::connection('copytest')->table('users')->count()); // dry-run não grava

        $this->artisan('trackscore:copy-data', ['--from' => 'sqlite', '--to' => 'copytest'])->assertSuccessful();
        $this->assertSame(1, DB::connection('copytest')->table('users')->count());
        $this->assertSame('copiado', DB::connection('copytest')->table('users')->value('username'));
        $this->assertSame('Texto da avaliação', DB::connection('copytest')->table('reviews')->value('body'));
        $this->assertSame(2, DB::connection('copytest')->table('tracks')->count());
        $this->assertSame(1, DB::table('users')->count()); // origem intacta
    }

    public function test_refuses_when_destination_already_has_data(): void
    {
        User::factory()->create();
        DB::connection('copytest')->table('users')->insert(['name' => 'x', 'username' => 'ja-existe', 'email' => 'x@example.test', 'password' => 'x', 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('trackscore:copy-data', ['--from' => 'sqlite', '--to' => 'copytest'])->assertFailed();
        $this->assertSame(1, DB::connection('copytest')->table('users')->count()); // nada foi acrescentado
    }
}
