<?php

namespace Tests\Feature;

use App\Models\MusicList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UnifiedSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_results_are_grouped_by_category_with_real_data_only(): void
    {
        Http::fake($this->fakeDeezerSearch());
        User::factory()->create(['username' => 'lanafan', 'display_name' => 'Lana Fan']);
        $owner = User::factory()->create();
        MusicList::create(['user_id' => $owner->id, 'title' => 'Lana essenciais', 'slug' => 'lana-essenciais', 'is_public' => true]);
        MusicList::create(['user_id' => $owner->id, 'title' => 'Lana secreta', 'slug' => 'lana-secreta', 'is_public' => false]);

        $this->get('/buscar?q=lana')->assertOk()
            ->assertSeeInOrder(['Artistas', 'Lana Del Rey', 'Álbuns', 'Born To Die', 'Singles e EPs', 'Summertime Sadness', 'Músicas', 'Pessoas', 'Lana Fan', 'Listas', 'Lana essenciais'])
            ->assertDontSee('Lana secreta');
    }

    public function test_results_already_in_the_catalog_link_to_local_pages(): void
    {
        // Regressão: com o catálogo populado, a busca precisa associar cada resultado externo ao registro local.
        Http::fake($this->fakeDeezerAlbum());
        $album = app(\App\Services\Music\CatalogImporter::class)->album('deezer', '302127');
        $track = $album->tracks->first();
        $artist = $album->artists->first();

        $lookup = app(\App\Services\Music\CatalogLookup::class);
        $items = [['kind' => 'artist', 'source' => 'deezer', 'id' => '27', 'name' => 'Daft Punk']];
        $this->assertSame(route('artists.show', $artist->slug), $lookup->annotate($items, 'artist')[0]['url_local_or_resolve']);
        $items = [['kind' => 'track', 'source' => 'deezer', 'id' => '9001', 'title' => 'One More Time']];
        $this->assertSame(route('tracks.show', $track->slug), $lookup->annotate($items, 'track')[0]['url_local_or_resolve']);
        $items = [['kind' => 'album', 'source' => 'deezer', 'id' => '302127', 'title' => 'Discovery', 'year' => 2001]];
        $this->assertSame(route('albums.show', $album->slug), $lookup->annotate($items, 'album')[0]['url_local_or_resolve']);
    }

    public function test_deluxe_edition_is_listed_separately_from_the_original(): void
    {
        Http::fake($this->fakeDeezerSearch());
        $this->get('/buscar?q=lana')->assertSee('Born To Die')->assertSee('Born To Die (Deluxe Version)');
    }

    public function test_same_release_from_two_sources_is_merged(): void
    {
        Http::fake($this->fakeDeezerSearch() + ['itunes.apple.com/*' => Http::response(['results' => []])]);
        $manager = app(\App\Services\Music\MusicManager::class);
        $merged = $manager->merge([
            [['kind' => 'album', 'source' => 'deezer', 'id' => '1', 'title' => 'Born To Die', 'artist' => 'Lana Del Rey', 'type' => 'album', 'year' => null, 'cover' => 'c1']],
            [['kind' => 'album', 'source' => 'itunes', 'id' => '2', 'title' => 'Born to Die', 'artist' => 'Lana Del Rey', 'type' => 'album', 'year' => 2012, 'cover' => 'c2'],
             ['kind' => 'album', 'source' => 'itunes', 'id' => '3', 'title' => 'Born to Die (Deluxe)', 'artist' => 'Lana Del Rey', 'type' => 'album', 'year' => 2012, 'cover' => 'c3']],
        ], 'album');

        $this->assertCount(2, $merged);
        $this->assertSame(2012, $merged[0]['year']);               // preenchido pela segunda fonte
        $this->assertSame('c1', $merged[0]['cover']);              // fonte prioritária mantida
        $this->assertSame(['deezer' => '1', 'itunes' => '2'], $merged[0]['alt']);
    }

    public function test_items_without_cover_show_placeholder_instead_of_random_images(): void
    {
        Http::fake([
            'api.deezer.com/search/album*' => Http::response(['data' => [['id' => 5, 'title' => 'Sem Capa', 'cover_xl' => 'https://cdn-images.dzcdn.net/images/cover//1000x1000-000000-80-0-0.jpg', 'record_type' => 'album', 'artist' => ['id' => 1, 'name' => 'X']]]]),
            'api.deezer.com/*' => Http::response(['data' => []]),
            'itunes.apple.com/*' => Http::response(['results' => []]),
            'musicbrainz.org/*' => Http::response(['artists' => [], 'release-groups' => []]),
        ]);
        $html = $this->get('/buscar?q=sem+capa')->assertOk()->getContent();
        $this->assertStringContainsString('class="ph"', $html);
        $this->assertStringNotContainsString('cover//', $html);
    }

    public function test_search_history_is_recorded_for_logged_users_and_can_be_cleared(): void
    {
        Http::fake($this->fakeDeezerSearch());
        $user = User::factory()->create();
        $this->actingAs($user)->get('/buscar?q=lana')->assertOk();
        $this->assertDatabaseHas('search_history', ['user_id' => $user->id, 'term' => 'lana']);

        $this->actingAs($user)->get('/buscar')->assertSee('Pesquisas recentes')->assertSee('lana');
        $this->actingAs($user)->delete('/buscar/historico')->assertRedirect();
        $this->assertDatabaseMissing('search_history', ['user_id' => $user->id]);
    }

    public function test_like_wildcards_in_query_do_not_match_everything(): void
    {
        $this->makeAlbum('Qualquer', 'Alguem');
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('x'));
        $this->get('/buscar?q=%25%25')->assertOk()->assertDontSee('Qualquer');
    }
}
