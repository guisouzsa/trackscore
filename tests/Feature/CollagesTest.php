<?php

namespace Tests\Feature;

use App\Models\Collage;
use App\Models\MusicList;
use App\Models\Review;
use App\Models\SpotifyConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CollagesTest extends TestCase
{
    use RefreshDatabase;

    private function ts(int $id, string $kind = 'album'): array { return ['key' => "ts:$kind:$id", 'src' => 'ts', 'kind' => $kind, 'ref' => $id]; }

    private function payload(array $items, array $over = []): array
    {
        return array_replace_recursive(['title' => 'Minha', 'description' => 'desc', 'is_public' => false,
            'config' => ['layout' => 'overlap', 'bg' => 'mist', 'aspect' => 'story', 'gap' => 10, 'size' => 100, 'rotation' => 5, 'align' => 'left',
                'show' => ['title' => true, 'description' => false, 'user' => true, 'count' => true, 'date' => false, 'brand' => true, 'names' => true, 'artists' => true, 'pos' => true, 'rating' => true, 'stars' => false, 'origin' => true, 'period' => true],
                'c1' => '#0f1722', 'c2' => '#344c65', 'intensity' => 40, 'meta' => ['period' => 'Últimos 6 meses']],
            'items' => $items], $over);
    }

    private function review(User $u, $album, float $r = 4): void { Review::create(['user_id' => $u->id, 'album_id' => $album->id, 'rating' => $r]); }

    private function connectSpotify(User $u, array $snapshot): void
    {
        $u->unsetRelation('spotifyConnection');
        SpotifyConnection::create(['user_id' => $u->id, 'access_token' => 'tok', 'refresh_token' => 'r', 'expires_at' => now()->addHour(), 'scope' => 'user-top-read']);
        Cache::put('spotify:snapshot:'.$u->id, $snapshot, 600);
    }

    private function snapshot(): array
    {
        $a = [['name' => 'Artista Spotify', 'image' => 'https://i.scdn.co/image/abc', 'url' => null]];
        $t = [['name' => 'Faixa Spotify', 'artist' => 'Quem Toca', 'album' => 'Alb', 'image' => 'https://i.scdn.co/image/def', 'url' => null]];
        return ['error' => null, 'error_code' => null, 'synced_at' => now()->toIso8601String(), 'week' => ['plays' => 3, 'partial' => true, 'artists' => [['name' => 'Semanal', 'count' => 2, 'image' => null]], 'tracks' => []],
            'ranges' => ['short_term' => ['artists' => $a, 'tracks' => $t], 'medium_term' => ['artists' => $a, 'tracks' => $t], 'long_term' => ['artists' => [], 'tracks' => []]], 'recent' => [], 'recent_artists' => [], 'recent_tracks' => []];
    }

    public function test_create_edit_save_and_reopen_keeps_only_references(): void
    {
        $u = User::factory()->create(); $a = $this->makeAlbum('A', 'X'); $b = $this->makeAlbum('B', 'Y');
        $this->review($u, $a); $this->review($u, $b);
        $this->actingAs($u)->post(route('collages.store'), ['title' => 'Verão'])->assertRedirect();
        $c = Collage::first();
        $this->assertSame('story', $c->config['aspect']);                                 // Stories é o formato principal
        $this->get(route('collages.edit', $c))->assertOk()->assertSee('data-canvas', false)->assertSee('Escolher conteúdo')->assertSee('Escolher modelo', false)->assertSee('Personalizar', false);
        $this->putJson(route('collages.update', $c), $this->payload([$this->ts($a->id), $this->ts($b->id) + ['x' => 0.4, 'y' => 0.5, 's' => 0.3, 'r' => 4, 'z' => 1]], ['is_public' => true]))->assertOk();
        $c->refresh();
        $this->assertSame('overlap', $c->config['layout']); $this->assertTrue($c->is_public);
        $this->assertSame([$a->id, $b->id], array_column($c->items, 'ref'));
        $this->assertStringNotContainsString('http', json_encode($c->items));            // nenhuma capa/URL guardada para itens do Track Score
        $this->get(route('collages.edit', $c))->assertSee('"layout":"overlap"', false);
    }

    public function test_validation_rejects_bad_values_and_foreign_items(): void
    {
        $u = User::factory()->create(); $o = User::factory()->create(); $a = $this->makeAlbum(); $theirs = $this->makeAlbum('Alheio', 'Outro');
        $this->review($u, $a); $this->review($o, $theirs);
        $c = $u->collages()->create(['title' => 't', 'config' => Collage::DEFAULT_CONFIG, 'items' => []]);
        foreach ([['config' => ['layout' => 'x']], ['config' => ['gap' => 999]], ['config' => ['bg' => 'url(x)']], ['config' => ['c1' => 'red']], ['title' => str_repeat('a', 81)]] as $bad) {
            $this->actingAs($u)->putJson(route('collages.update', $c), $this->payload([$this->ts($a->id)], $bad))->assertStatus(422);
        }
        $this->putJson(route('collages.update', $c), $this->payload([$this->ts(99999)]))->assertStatus(422);
        $this->putJson(route('collages.update', $c), $this->payload([$this->ts($theirs->id)]))->assertStatus(422);          // álbum que não é da conta
        $this->putJson(route('collages.update', $c), $this->payload([$this->ts($a->id), $this->ts($a->id)]))->assertStatus(422);   // duplicado
        $this->putJson(route('collages.update', $c), $this->payload(array_map(fn ($i) => $this->ts($i + 1000), range(1, 41))))->assertStatus(422);
        $this->putJson(route('collages.update', $c), $this->payload([['key' => 'sp:artist:x', 'src' => 'sp', 'kind' => 'artist', 'n' => 'X', 'i' => 'https://evil.example/x.png']]))->assertOk();
        $this->assertArrayNotHasKey('i', $c->fresh()->items[0]);                           // imagem fora do Spotify é descartada
    }

    public function test_only_owner_edits_and_privacy_of_public_page(): void
    {
        $owner = User::factory()->create(); $other = User::factory()->create(); $a = $this->makeAlbum();
        $this->review($owner, $a);
        $c = $owner->collages()->create(['title' => 'Privada', 'config' => Collage::DEFAULT_CONFIG, 'items' => [$this->ts($a->id)]]);
        $this->actingAs($other)->get(route('collages.edit', $c))->assertForbidden();
        $this->putJson(route('collages.update', $c), $this->payload([]))->assertForbidden();
        $this->delete(route('collages.destroy', $c))->assertForbidden();
        $this->post(route('collages.duplicate', $c))->assertForbidden();
        $this->get(route('collages.show', $c))->assertNotFound();                          // privada: só o dono
        $this->actingAs($owner)->get(route('collages.show', $c))->assertOk();
        $c->update(['is_public' => true]);
        $this->actingAs($other)->get(route('collages.show', $c))->assertOk()->assertSee('Privada');
        auth()->logout();
        $this->get(route('collages.show', $c))->assertOk();
        $this->get(route('collages.index'))->assertRedirect(route('login'));
    }

    public function test_legacy_collage_with_only_ids_still_opens(): void
    {
        $u = User::factory()->create(); $a = $this->makeAlbum('Antigo');
        $c = $u->collages()->create(['title' => 'Velha', 'config' => ['layout' => 'grid', 'bg' => 'white', 'aspect' => 'square'], 'items' => [['id' => $a->id]], 'is_public' => true]);
        $this->actingAs($u)->get(route('collages.edit', $c))->assertOk()->assertSee('ts:album:'.$a->id, false)->assertSee('Antigo');
        $this->get(route('collages.index'))->assertOk()->assertSee('Velha');
    }

    public function test_from_list_search_only_own_albums_duplicate_and_delete(): void
    {
        $u = User::factory()->create(); $o = User::factory()->create();
        $mine = $this->makeAlbum('Meu Disco'); $theirs = $this->makeAlbum('Disco Alheio');
        $this->review($u, $mine); $this->review($o, $theirs);
        $list = MusicList::create(['user_id' => $u->id, 'title' => 'Favoritos 2026', 'slug' => 'fav', 'is_public' => true]);
        $list->albums()->attach($mine->id, ['position' => 1]);
        $this->actingAs($u)->post(route('collages.store'), ['list' => $list->id]);
        $c = Collage::first(); $this->assertSame('Favoritos 2026', $c->title); $this->assertSame([$mine->id], array_column($c->items, 'ref'));
        $this->actingAs($o)->post(route('collages.store'), ['list' => $list->id])->assertNotFound();
        $r = $this->actingAs($u)->getJson(route('collages.search', ['q' => 'Disco']))->assertOk();
        $this->assertSame(['Meu Disco'], array_map(fn ($i) => $i['album']['title'], $r->json('data')));
        $c->update(['is_public' => true]);
        $this->post(route('collages.duplicate', $c))->assertRedirect();
        $copy = Collage::where('id', '!=', $c->id)->first();
        $this->assertFalse($copy->is_public);                                              // cópia nunca nasce pública
        $this->assertNotSame($c->slug, $copy->slug); $this->assertSame($c->items, $copy->items);
        $this->delete(route('collages.destroy', $c))->assertRedirect(route('collages.index'));
        $this->assertSame(1, Collage::count());
    }

    public function test_track_score_sources_return_only_own_records_by_category(): void
    {
        $u = User::factory()->create(); $o = User::factory()->create();
        $fav = $this->makeAlbum('Favorito'); $rev = $this->makeAlbum('Avaliado'); $other = $this->makeAlbum('Do outro');
        DB::table('favorites')->insert(['user_id' => $u->id, 'album_id' => $fav->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('favorites')->insert(['user_id' => $o->id, 'album_id' => $other->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->review($u, $rev, 4.5);
        $this->actingAs($u);
        $f = $this->getJson(route('collages.source', ['s' => 'ts.fav_albums']))->assertOk();
        $this->assertSame(['Favorito'], array_map(fn ($i) => $i['album']['title'], $f->json('items')));
        $this->assertSame('ts', $f->json('items.0.src'));
        $r = $this->getJson(route('collages.source', ['s' => 'ts.top_reviews']))->assertOk();
        $this->assertSame(['Avaliado'], array_map(fn ($i) => $i['album']['title'], $r->json('items')));
        $this->assertSame(4.5, $r->json('items.0.rating'));
        $this->getJson(route('collages.source', ['s' => 'ts.fav_artists']))->assertOk()->assertJsonCount(0, 'items');   // ausência de dados: lista vazia, sem erro
        $this->getJson(route('collages.source', ['s' => 'ts.desconhecida']))->assertStatus(422);
    }

    public function test_spotify_source_requires_connection_and_is_kept_separate(): void
    {
        $u = User::factory()->create(); $a = $this->makeAlbum(); DB::table('favorites')->insert(['user_id' => $u->id, 'album_id' => $a->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($u)->getJson(route('collages.source', ['s' => 'sp.artists']))->assertStatus(409)->assertJsonPath('code', 'not_connected');
        $this->get(route('collages.edit', Collage::create(['user_id' => $u->id, 'title' => 'x', 'config' => Collage::DEFAULT_CONFIG, 'items' => []])))->assertOk()->assertSee('Conectar Spotify');   // sem Spotify: só Track Score
        $this->connectSpotify($u, $this->snapshot());
        $r = $this->getJson(route('collages.source', ['s' => 'sp.artists', 'range' => 'short_term']))->assertOk();
        $this->assertSame('Artista Spotify', $r->json('items.0.album.title')); $this->assertSame('sp', $r->json('items.0.src'));
        $this->assertSame('Últimas 4 semanas', $r->json('meta.period'));
        $t = $this->getJson(route('collages.source', ['s' => 'sp.tracks', 'range' => 'medium_term']))->assertOk();
        $this->assertSame('Quem Toca', $t->json('items.0.album.artist'));
        $w = $this->getJson(route('collages.source', ['s' => 'sp.artists', 'range' => 'week']))->assertOk();
        $this->assertStringContainsString('calculado', $w->json('meta.period')); $this->assertStringContainsString('50', $w->json('meta.note'));
        $this->getJson(route('collages.source', ['s' => 'sp.artists', 'range' => 'long_term']))->assertOk()->assertJsonCount(0, 'items');   // período sem dados
        $this->getJson(route('collages.source', ['s' => 'sp.artists', 'range' => 'inventado']))->assertStatus(422);
        $this->assertStringNotContainsString('tok', $r->getContent());                          // nenhum token na resposta
        $this->getJson(route('collages.source', ['s' => 'ts.fav_albums']))->assertJsonMissing(['src' => 'sp']);
    }

    public function test_mixed_collage_saves_both_origins_and_public_view_hides_private_spotify_and_ratings(): void
    {
        $owner = User::factory()->create(['privacy' => ['spotify' => false, 'reviews' => false]]); $a = $this->makeAlbum('Misto');
        $this->review($owner, $a, 5);
        $c = $owner->collages()->create(['title' => 'Mista', 'config' => Collage::DEFAULT_CONFIG, 'items' => []]);
        $items = [$this->ts($a->id), ['key' => 'sp:artist:fulano', 'src' => 'sp', 'kind' => 'artist', 'n' => 'Fulano', 'i' => 'https://i.scdn.co/image/zzz']];
        $this->actingAs($owner)->putJson(route('collages.update', $c), $this->payload($items, ['is_public' => true]))->assertOk();
        $saved = $c->fresh()->items; $this->assertSame(['ts', 'sp'], array_column($saved, 'src')); $this->assertSame('Fulano', $saved[1]['n']);
        $this->get(route('collages.edit', $c))->assertSee('Fulano')->assertSee('"rating":5', false);                    // dono vê tudo
        auth()->logout();
        $page = $this->get(route('collages.show', $c))->assertOk();
        $page->assertDontSee('Fulano')->assertDontSee('"rating":5', false)->assertSee('Misto');                          // visitante: sem Spotify privado nem nota
        $owner->update(['privacy' => ['spotify' => true, 'reviews' => true]]);
        $this->get(route('collages.show', $c))->assertSee('Fulano')->assertSee('"rating":5', false);
    }

    public function test_every_background_and_aspect_is_accepted_and_index_page_works(): void
    {
        $u = User::factory()->create(); $a = $this->makeAlbum('Capa X'); $this->review($u, $a);
        $this->actingAs($u)->get(route('collages.index'))->assertOk()->assertSee('Nenhuma colagem ainda');
        $c = $u->collages()->create(['title' => 'Uma colagem', 'config' => Collage::DEFAULT_CONFIG, 'items' => [$this->ts($a->id)]]);
        foreach (Collage::BACKGROUNDS as $bg) $this->putJson(route('collages.update', $c), $this->payload([$this->ts($a->id)], ['config' => ['bg' => $bg]]))->assertOk();
        foreach (['story', 'portrait', 'square'] as $ar) $this->putJson(route('collages.update', $c), $this->payload([$this->ts($a->id)], ['config' => ['aspect' => $ar]]))->assertOk();
        $list = MusicList::create(['user_id' => $u->id, 'title' => 'Minha lista', 'slug' => 'ml', 'is_public' => true]);
        MusicList::create(['user_id' => $u->id, 'title' => 'Lista vazia', 'slug' => 'lv', 'is_public' => true]);
        $list->albums()->attach($a->id, ['position' => 1]);
        $this->get(route('collages.index'))->assertOk()->assertSee('Minha')->assertSee('Minha lista (1)')->assertDontSee('Lista vazia')->assertSee('Duplicar');
    }

    public function test_profile_shows_spotify_and_collage_buttons_side_by_side(): void
    {
        $u = User::factory()->create(['username' => 'gui']);
        $html = $this->actingAs($u)->get(route('profile.show', 'gui'))->assertOk()->assertSee('Conectar Spotify')->assertSee('Criar colagem')->getContent();
        $this->assertLessThan(700, abs(strpos($html, 'Criar colagem') - strpos($html, 'Conectar Spotify')));                 // lado a lado, no mesmo grupo
        $this->assertStringContainsString('act-pair', $html);
        $this->connectSpotify($u, $this->snapshot());
        $this->get(route('profile.show', 'gui'))->assertOk()->assertSee('Criar colagem');
    }
}
