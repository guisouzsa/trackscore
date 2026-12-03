<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\User;
use App\Services\Explorer\ExplorerFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExplorerTest extends TestCase
{
    use RefreshDatabase;

    private function album(int $id, string $title): array
    {
        return ['id' => $id, 'title' => $title, 'link' => "https://deezer.test/{$id}", 'record_type' => 'album', 'nb_tracks' => 10,
            'cover_xl' => "https://cdn-images.dzcdn.net/images/cover/x{$id}/1000x1000-000000-80-0-0.jpg", 'artist' => ['id' => 5, 'name' => 'Artista '.$id]];
    }

    private bool $down = false;
    private array $albums = [];

    /** Fontes simuladas; $this->down derruba todas (HTTP 500) sem trocar os fakes. */
    private function fakeChart(array $albums): void
    {
        $this->albums = $albums;
        Http::fake(function ($request) {
            $url = $request->url();
            if ($this->down) return Http::response('erro', 500);
            return match (true) {
                str_contains($url, '/chart/') && str_contains($url, '/albums') => Http::response(['data' => $this->albums]),
                str_contains($url, '/chart/') && str_contains($url, '/tracks') => Http::response(['data' => [['id' => 9, 'title' => 'Faixa', 'duration' => 200, 'artist' => ['id' => 5, 'name' => 'A'], 'album' => ['id' => 1, 'title' => 'Alb']]]]),
                str_contains($url, '/chart/') && str_contains($url, '/artists') => Http::response(['data' => [['id' => 5, 'name' => 'Cantora', 'picture_xl' => 'https://cdn-images.dzcdn.net/images/artist/x/1000x1000-000000-80-0-0.jpg']]]),
                str_contains($url, 'deezer.com/genre') => Http::response(['data' => [['id' => 0, 'name' => 'Todos'], ['id' => 132, 'name' => 'Pop']]]),
                str_contains($url, 'deezer.com/album/') => Http::response(['id' => 1, 'release_date' => now()->subDays(10)->toDateString()]),
                str_contains($url, 'marketingtools') => Http::response(['feed' => ['results' => [['id' => '77', 'name' => 'Mais Tocado', 'artistName' => 'Fulana', 'artistId' => '8', 'releaseDate' => '2026-11-01', 'artworkUrl100' => 'https://is1-ssl.mzstatic.com/image/thumb/x/100x100bb.jpg', 'url' => 'https://music.apple.com/x', 'genres' => [['name' => 'Pop']]]]]]),
                default => Http::response('', 404),
            };
        });
    }

    public function test_first_open_without_cache_renders_skeletons_and_calls_no_external_api(): void
    {
        $this->fakeChart([]);
        $res = $this->get(route('discover'))->assertOk();
        $res->assertSee('data-explorer', false)->assertSee('xp-sk', false)->assertSee('data-state="missing"', false);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/chart/') || str_contains($r->url(), 'marketingtools'));
    }

    public function test_refresh_fills_one_category_then_is_idempotent_while_fresh(): void
    {
        $this->fakeChart([$this->album(1, 'Disco Um'), $this->album(2, 'Disco Dois')]);
        $this->postJson(route('discover.refresh', 'popular'))->assertOk()->assertJsonPath('status', 'refreshed')->assertJsonPath('state', 'fresh');
        $sent = Http::recorded()->count();
        $this->postJson(route('discover.refresh', 'popular'))->assertJsonPath('status', 'fresh');
        $this->postJson(route('discover.refresh', 'artists'))->assertJsonPath('status', 'fresh'); // mesma chamada abasteceu o grupo
        $this->assertSame($sent, Http::recorded()->count(), 'não pode chamar a fonte de novo enquanto fresco');
        $this->get(route('discover'))->assertSee('Disco Um');
        $this->assertStringNotContainsString('xp-sk', $this->getJson(route('discover.data'))->json('sections.popular.html')); // pronto: sem esqueleto
    }

    public function test_stale_data_is_kept_and_flagged_when_source_fails(): void
    {
        $this->fakeChart([$this->album(1, 'Disco Um')]);
        $this->postJson(route('discover.refresh', 'popular'))->assertJsonPath('status', 'refreshed');
        $env = Cache::get('explorer:v1:popular:0'); $env['fetched_at'] = time() - 7200; Cache::put('explorer:v1:popular:0', $env, 3600);
        $this->down = true;
        $this->postJson(route('discover.refresh', 'popular'))->assertOk()->assertJsonPath('status', 'failed')->assertJsonPath('state', 'stale')
            ->assertJsonFragment(['updated' => $env['fetched_at']]);
        $this->get(route('discover'))->assertSee('Disco Um')->assertSee('Dados em cache');
        $this->postJson(route('discover.refresh', 'popular'))->assertJsonPath('status', 'backoff'); // não martela a fonte
    }

    public function test_all_sources_down_shows_unavailable_instead_of_endless_skeleton(): void
    {
        $this->fakeChart([]); $this->down = true;
        $res = $this->postJson(route('discover.refresh', 'plays'))->assertJsonPath('status', 'failed')->assertJsonPath('state', 'missing');
        $this->assertStringContainsString('Fonte indisponível', $res->json('html'));
        $this->assertStringNotContainsString('xp-sk', $res->json('html'));
    }

    public function test_concurrent_refresh_is_blocked_by_lock(): void
    {
        $this->fakeChart([$this->album(1, 'Disco Um')]);
        $lock = Cache::lock('explorer:lock:chart:0', 30); $this->assertTrue($lock->get());
        $this->postJson(route('discover.refresh', 'popular'))->assertJsonPath('status', 'busy');
        Http::assertNothingSent();
        $lock->release();
    }

    public function test_apple_plays_and_other_metrics_are_labelled_separately(): void
    {
        $this->fakeChart([$this->album(1, 'Disco Um')]);
        $this->postJson(route('discover.refresh', 'plays'))->assertJsonPath('status', 'refreshed');
        $this->assertStringContainsString('Mais Tocado', $this->getJson(route('discover.data'))->json('sections.plays.html'));
        $page = $this->get(route('discover'))->assertOk();
        $page->assertSee('Mais populares')->assertSee('Mais ouvidos')->assertSee('Em crescimento')->assertSee('Apple Music');
    }

    public function test_genre_filter_hides_sections_without_genre_data(): void
    {
        $this->fakeChart([]);
        $page = $this->get(route('discover', ['genero' => 132]))->assertOk();
        $page->assertDontSee('data-xp-section="plays"', false)->assertDontSee('data-xp-section="brazil"', false)->assertSee('data-xp-section="popular"', false);
    }

    public function test_rising_uses_only_external_chart_position_history(): void
    {
        $feed = app(ExplorerFeed::class);
        $current = [['id' => '1', 'title' => 'A'], ['id' => '2', 'title' => 'B'], ['id' => '3', 'title' => 'C'], ['id' => '4', 'title' => 'D'], ['id' => '9', 'title' => 'Novo']];
        $this->assertSame([[], null], $feed->rising(0, $current));
        DB::table('explorer_snapshots')->insert(['category' => 'popular', 'scope' => '0', 'captured_at' => now()->subHours(10),
            'items' => json_encode([['id' => '2', 'position' => 1], ['id' => '3', 'position' => 2], ['id' => '4', 'position' => 3], ['id' => '1', 'position' => 9]])]);
        [$items] = $feed->rising(0, $current);
        $ids = array_column($items, 'id');
        $this->assertSame('1', $ids[0]);            // subiu de 9 para 1
        $this->assertSame(8, $items[0]['rise']);
        $this->assertContains('9', $ids);           // entrou na parada
        $this->assertNotContains('2', $ids);        // caiu de posição: não é crescimento
    }

    public function test_explorer_ignores_community_ratings_lists_and_user_history(): void
    {
        $user = User::factory()->create();
        $loved = Album::create(['title' => 'Favorito da Comunidade', 'slug' => 'favorito-da-comunidade', 'dedupe_key' => 'fav', 'release_year' => 2026, 'release_type' => 'album']);
        DB::table('reviews')->insert(['user_id' => $user->id, 'album_id' => $loved->id, 'rating' => 5, 'created_at' => now(), 'updated_at' => now()]);
        $this->fakeChart([$this->album(1, 'Disco Externo')]);
        $this->actingAs($user)->postJson(route('discover.refresh', 'popular'));

        $queries = [];
        DB::listen(function ($q) use (&$queries) { $queries[] = $q->sql; });
        $page = $this->actingAs($user)->get(route('discover'))->assertOk();

        $page->assertSee('Disco Externo')->assertDontSee('Favorito da Comunidade')->assertDontSee('comunidade do TrackScore')->assertDontSee('Listas populares');
        $touched = collect($queries)->filter(fn ($sql) => preg_match('/\b(from|join)\s+["`]?(reviews|track_reviews|favorites|favorite_albums|music_lists|lists|list_items|library_entries)\b/i', $sql));
        $this->assertTrue($touched->isEmpty(), 'o Explorer não pode consultar dados de usuários: '.$touched->implode(' | '));
    }

    public function test_data_endpoint_returns_cached_sections_without_network(): void
    {
        $this->fakeChart([]);
        $this->getJson(route('discover.data', ['genero' => 0, 'tipo' => 'ep']))->assertOk()
            ->assertJsonStructure(['sections' => ['popular' => ['state', 'hash', 'html', 'section', 'meta']]]);
        Http::assertNothingSent();
    }

    public function test_refresh_command_runs_and_prunes(): void
    {
        $this->fakeChart([$this->album(1, 'Disco Um')]);
        $this->artisan('explorer:refresh', ['--category' => ['popular']])->assertSuccessful();
        $this->assertSame(1, DB::table('explorer_snapshots')->count());
        DB::table('explorer_snapshots')->insert(['category' => 'popular', 'scope' => '0', 'items' => '[]', 'captured_at' => now()->subDays(100)]);
        $this->artisan('explorer:refresh', ['--prune' => true])->assertSuccessful();
        $this->assertSame(1, DB::table('explorer_snapshots')->count());
    }
}
