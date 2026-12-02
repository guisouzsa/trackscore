<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Track;
use App\Models\User;
use App\Services\Music\CatalogImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolving_an_external_album_imports_it_with_tracks_and_ids(): void
    {
        Http::fake($this->fakeDeezerAlbum());

        $response = $this->get('/d/deezer/album/302127');
        $album = Album::firstOrFail();
        $response->assertRedirect(route('albums.show', $album->slug));

        $this->assertSame('Discovery', $album->title);
        $this->assertSame(2001, $album->release_year);
        $this->assertSame('724384960650', $album->upc);
        $this->assertSame('Daft Life', $album->label);
        $this->assertSame(532000, $album->duration_ms);
        $this->assertSame(['Electro'], $album->genres->pluck('name')->all());
        $this->assertSame(2, $album->tracks()->count());
        $this->assertDatabaseHas('external_identifiers', ['album_id' => $album->id, 'source' => 'deezer', 'external_id' => '302127']);
        $this->assertDatabaseHas('track_external_identifiers', ['source' => 'deezer', 'external_id' => '9001']);
        $this->assertDatabaseHas('tracks', ['title' => 'One More Time', 'isrc' => 'GBDUW0000053', 'duration_ms' => 320000]);
        $this->assertDatabaseHas('artist_external_identifiers', ['source' => 'deezer', 'external_id' => '27']);

        $this->get(route('albums.show', $album->slug))->assertOk()->assertSee('One More Time')->assertSee('Daft Life');
    }

    public function test_catalog_is_shared_second_user_reuses_the_same_record(): void
    {
        Http::fake($this->fakeDeezerAlbum());
        $importer = app(CatalogImporter::class);

        $first = $importer->album('deezer', '302127');
        $second = $importer->album('deezer', '302127');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Album::count());
        $this->assertSame(1, Artist::count());
        $this->assertSame(2, Track::count());
        Http::assertSentCount(2); // a segunda chamada não consultou a fonte
    }

    public function test_same_release_from_another_source_is_deduplicated_but_deluxe_is_not(): void
    {
        Http::fake($this->fakeDeezerAlbum());
        $importer = app(CatalogImporter::class);
        $original = $importer->album('deezer', '302127');

        // O mesmo lançamento vindo do iTunes (outra fonte, título em caixa diferente)
        $same = $importer->persistAlbum([
            'kind' => 'album', 'source' => 'itunes', 'id' => '555', 'title' => 'discovery', 'artist' => 'Daft Punk', 'artists' => ['Daft Punk'], 'artist_id' => '8',
            'cover' => 'https://is1-ssl.mzstatic.com/a/b/1000x1000bb.jpg', 'year' => 2001, 'date' => '2001-03-12', 'type' => 'album', 'track_count' => 14, 'url' => 'https://music.apple.com/x',
            'genres' => ['Dance'], 'upc' => null, 'label' => null, 'duration_ms' => null, 'tracks' => [],
        ]);
        $this->assertSame($original->id, $same->id);
        $this->assertDatabaseHas('external_identifiers', ['album_id' => $original->id, 'source' => 'itunes', 'external_id' => '555']);

        // Edição deluxe é outro registro
        $deluxe = $importer->persistAlbum([
            'kind' => 'album', 'source' => 'itunes', 'id' => '556', 'title' => 'Discovery (Deluxe Edition)', 'artist' => 'Daft Punk', 'artists' => ['Daft Punk'], 'artist_id' => '8',
            'cover' => null, 'year' => 2001, 'date' => null, 'type' => 'album', 'track_count' => 20, 'url' => null, 'genres' => [], 'upc' => null, 'label' => null, 'duration_ms' => null, 'tracks' => [],
        ]);
        $this->assertNotSame($original->id, $deluxe->id);
        $this->assertSame('deluxe', $deluxe->edition);
        $this->assertSame(2, Album::count());
        $this->assertSame(1, Artist::count());
    }

    public function test_same_title_different_artist_creates_distinct_albums(): void
    {
        $importer = app(CatalogImporter::class);
        $base = ['kind' => 'album', 'source' => 'deezer', 'cover' => null, 'year' => 2010, 'date' => null, 'type' => 'album', 'track_count' => 10, 'url' => null, 'genres' => [], 'upc' => null, 'label' => null, 'duration_ms' => null, 'tracks' => []];
        $a = $importer->persistAlbum($base + ['id' => '1', 'title' => 'Greatest Hits', 'artist' => 'Queen', 'artists' => ['Queen'], 'artist_id' => '1']);
        $b = $importer->persistAlbum($base + ['id' => '2', 'title' => 'Greatest Hits', 'artist' => 'ABBA', 'artists' => ['ABBA'], 'artist_id' => '2']);
        $this->assertNotSame($a->id, $b->id);
        $this->assertNotSame($a->slug, $b->slug);
    }

    public function test_missing_fields_do_not_break_import(): void
    {
        $album = app(CatalogImporter::class)->persistAlbum([
            'kind' => 'album', 'source' => 'musicbrainz', 'id' => 'abc-123', 'title' => 'Sem Metadados', 'artist' => null, 'artists' => [], 'artist_id' => null,
            'cover' => null, 'year' => null, 'date' => null, 'type' => 'other', 'track_count' => null, 'url' => null, 'genres' => [], 'upc' => null, 'label' => null, 'duration_ms' => null, 'tracks' => [],
        ]);
        $this->assertSame('Artistas variados', $album->artists->first()->name);
        $this->get(route('albums.show', $album->slug))->assertOk()->assertSee('Tracklist indisponível');
    }

    public function test_resolver_handles_provider_outage(): void
    {
        Http::fake(['api.deezer.com/*' => Http::response('erro', 500)]);
        $this->get('/d/deezer/album/1')->assertRedirect(route('search'))->assertSessionHas('error');
        $this->assertSame(0, Album::count());
    }

    public function test_resolver_handles_unknown_and_malicious_items(): void
    {
        Http::fake(['api.deezer.com/*' => Http::response(['error' => ['type' => 'DataException']])]);
        $this->get('/d/deezer/album/99999999')->assertNotFound();
        $this->get('/d/foo/album/1')->assertNotFound();
        $this->get('/d/deezer/album/..%2F..%2Fetc')->assertNotFound();
        $this->get('/d/deezer/playlist/1')->assertNotFound();
    }

    public function test_artist_page_shows_discography_grouped_by_type_and_bio_with_attribution(): void
    {
        Http::fake([
            'api.deezer.com/artist/27/albums*' => Http::response(['data' => [
                ['id' => 1, 'title' => 'Discovery', 'record_type' => 'album', 'release_date' => '2001-03-07', 'cover_xl' => 'https://cdn-images.dzcdn.net/images/cover/a/1000x1000-000000-80-0-0.jpg'],
                ['id' => 2, 'title' => 'Get Lucky', 'record_type' => 'single', 'release_date' => '2013-04-19'],
                ['id' => 3, 'title' => 'Random EP', 'record_type' => 'ep', 'release_date' => '2010-01-01'],
            ]]),
            'api.deezer.com/artist/27/top*' => Http::response(['data' => [['id' => 9001, 'title' => 'One More Time', 'duration' => 320, 'artist' => ['id' => 27, 'name' => 'Daft Punk'], 'album' => ['id' => 1, 'title' => 'Discovery']]]]),
            'api.deezer.com/artist/27' => Http::response(['id' => 27, 'name' => 'Daft Punk', 'picture_xl' => 'https://cdn-images.dzcdn.net/images/artist/z/1000x1000-000000-80-0-0.jpg']),
            'pt.wikipedia.org/*' => Http::response(['type' => 'standard', 'description' => 'dupla francesa de música eletrônica', 'extract' => 'Daft Punk foi uma dupla musical.', 'content_urls' => ['desktop' => ['page' => 'https://pt.wikipedia.org/wiki/Daft_Punk']]]),
        ]);
        $artist = app(CatalogImporter::class)->artistFor('Daft Punk', 'deezer', '27');

        $this->get(route('artists.show', $artist->slug))->assertOk()
            ->assertSeeInOrder(['Músicas populares', 'Álbuns', 'Discovery', 'EPs', 'Random EP', 'Singles', 'Get Lucky'])
            ->assertSee('Daft Punk foi uma dupla musical.')->assertSee('CC BY-SA');
    }

    public function test_wikipedia_homonym_that_is_not_a_musician_is_discarded(): void
    {
        Http::fake(['*.wikipedia.org/*' => Http::response(['type' => 'standard', 'description' => 'cidade da Itália', 'extract' => 'Uma cidade pequena.'])]);
        $this->assertNull(app(\App\Services\Music\MusicManager::class)->wikipedia->artistSummary('Milano'));
    }
}
