<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Music\MusicManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MusicSearchResilienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_page_survives_total_outage_and_falls_back_to_local_catalog(): void
    {
        $this->makeAlbum('Born to Die', 'Lana Del Rey');
        Http::fake(fn () => throw new ConnectionException('API indisponível'));

        $this->get('/buscar?q=born')->assertOk()
            ->assertSee('indisponíveis agora')
            ->assertSee('Born to Die');
    }

    public function test_fallback_source_is_used_only_when_main_source_fails(): void
    {
        Http::fake([
            'api.deezer.com/*' => Http::response('erro', 500),
            'itunes.apple.com/search*' => Http::response(['results' => [[
                'wrapperType' => 'collection', 'collectionId' => 99, 'collectionName' => 'Clube da Esquina', 'artistName' => 'Milton Nascimento',
                'releaseDate' => '1972-03-01T00:00:00Z', 'collectionType' => 'Album', 'primaryGenreName' => 'MPB', 'trackCount' => 21,
                'artworkUrl100' => 'https://is1-ssl.mzstatic.com/a/100x100bb.jpg',
            ]]]),
            'musicbrainz.org/*' => Http::response(['artists' => [], 'release-groups' => []]),
        ]);

        $result = app(MusicManager::class)->search('clube da esquina');
        $this->assertTrue($result['meta']['degraded']);
        $this->assertArrayHasKey('deezer', $result['meta']['failed']);
        $this->assertSame('Clube da Esquina', $result['albums'][0]['title']);
        $this->assertSame(1972, $result['albums'][0]['year']);
    }

    public function test_main_source_alone_is_enough_and_cached_results_avoid_new_requests(): void
    {
        Http::fake($this->fakeDeezerSearch());
        $manager = app(MusicManager::class);

        $first = $manager->search('lana', 8);
        $this->assertFalse($first['meta']['degraded']);
        $this->assertSame(['deezer'], $first['meta']['sources']);
        Http::assertSentCount(3); // artista, álbum e música em paralelo — nenhuma fonte de reserva

        $manager->search('lana', 8);
        Http::assertSentCount(3); // segunda busca saiu do cache
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'itunes') || str_contains($request->url(), 'musicbrainz'));
    }

    public function test_circuit_breaker_pauses_a_failing_source(): void
    {
        Http::fake(['api.deezer.com/*' => Http::response('erro', 500), 'itunes.apple.com/*' => Http::response(['results' => []]), 'musicbrainz.org/*' => Http::response([])]);
        $manager = app(MusicManager::class);
        foreach (['aaa', 'bbb', 'ccc'] as $term) $manager->search($term);
        $this->assertTrue(Cache::has('music:breaker:deezer:open'));

        Http::fake(['*' => Http::response(['data' => []])]);
        $result = $manager->search('ddd');
        $this->assertStringContainsString('em pausa', $result['meta']['failed']['deezer']);
    }

    public function test_suggest_endpoint_returns_json_and_degrades_gracefully(): void
    {
        Http::fake($this->fakeDeezerSearch());
        $this->getJson('/buscar/sugestoes?q=lana')->assertOk()->assertJsonPath('degraded', false)
            ->assertJsonPath('artists.0.title', 'Lana Del Rey')->assertJsonPath('tracks.0.title', 'Summertime Sadness');

        Cache::flush();
        Http::fake(fn () => throw new ConnectionException('offline'));
        $this->getJson('/buscar/sugestoes?q=outra')->assertOk()->assertJsonPath('degraded', true);
        $this->getJson('/buscar/sugestoes?q=a')->assertOk()->assertJsonPath('albums', []);
    }
}
