<?php

namespace Tests;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Track;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Nenhum teste pode acessar a rede: toda chamada HTTP precisa ser simulada explicitamente.
        Http::preventStrayRequests();
    }

    /** Cria um álbum do catálogo compartilhado (com artista e, opcionalmente, faixas). */
    protected function makeAlbum(string $title = 'Discovery', string $artist = 'Daft Punk', int $tracks = 0, array $attrs = []): Album
    {
        $artistModel = Artist::firstOrCreate(['slug' => Str::slug($artist)], ['name' => $artist]);
        $album = Album::create($attrs + [
            'title' => $title, 'slug' => Str::slug($title.' '.$artist.' '.Str::random(4)), 'release_type' => 'album',
            'release_year' => 2001, 'cover_url' => null, 'track_count' => $tracks ?: null,
            'dedupe_key' => \App\Support\Music\Normalizer::albumKey($title, $artist, 'album'),
        ]);
        $album->artists()->attach($artistModel->id, ['is_primary' => true]);
        for ($i = 1; $i <= $tracks; $i++) {
            $track = Track::create(['album_id' => $album->id, 'title' => "Faixa $i", 'track_number' => $i, 'disc_number' => 1, 'duration_ms' => 200000]);
            $track->update(['slug' => 'faixa-'.$i.'-'.$track->id]);
            $track->artists()->attach($artistModel->id, ['is_primary' => true]);
        }
        return $album->fresh();
    }

    /** Respostas simuladas do Deezer para a busca por "lana". */
    protected function fakeDeezerSearch(): array
    {
        $artist = ['id' => 1424821, 'name' => 'Lana Del Rey', 'picture_xl' => 'https://cdn-images.dzcdn.net/images/artist/abc/1000x1000-000000-80-0-0.jpg', 'link' => 'https://www.deezer.com/artist/1424821'];
        return [
            'api.deezer.com/search/artist*' => Http::response(['data' => [$artist]]),
            'api.deezer.com/search/album*' => Http::response(['data' => [
                ['id' => 1503260, 'title' => 'Born To Die', 'cover_xl' => 'https://cdn-images.dzcdn.net/images/cover/a1/1000x1000-000000-80-0-0.jpg', 'nb_tracks' => 12, 'record_type' => 'album', 'artist' => $artist],
                ['id' => 1503261, 'title' => 'Born To Die (Deluxe Version)', 'cover_xl' => 'https://cdn-images.dzcdn.net/images/cover/a2/1000x1000-000000-80-0-0.jpg', 'nb_tracks' => 15, 'record_type' => 'album', 'artist' => $artist],
                ['id' => 77, 'title' => 'Summertime Sadness', 'cover_xl' => 'https://cdn-images.dzcdn.net/images/cover/a3/1000x1000-000000-80-0-0.jpg', 'nb_tracks' => 1, 'record_type' => 'single', 'artist' => $artist],
            ]]),
            'api.deezer.com/search/track*' => Http::response(['data' => [
                ['id' => 555, 'title' => 'Summertime Sadness', 'duration' => 265, 'artist' => $artist, 'album' => ['id' => 1503260, 'title' => 'Born To Die', 'cover_xl' => 'https://cdn-images.dzcdn.net/images/cover/a1/1000x1000-000000-80-0-0.jpg']],
            ]]),
        ];
    }

    /** Detalhe simulado de um álbum do Deezer (com 2 faixas). */
    protected function fakeDeezerAlbum(int $id = 302127, string $title = 'Discovery', string $artist = 'Daft Punk', string $upc = '724384960650'): array
    {
        $a = ['id' => 27, 'name' => $artist];
        return [
            "api.deezer.com/album/{$id}/tracks*" => Http::response(['data' => [
                ['id' => 9001, 'title' => 'One More Time', 'duration' => 320, 'track_position' => 1, 'disk_number' => 1, 'isrc' => 'GBDUW0000053', 'artist' => $a, 'preview' => 'https://cdnt-preview.dzcdn.net/x.mp3'],
                ['id' => 9002, 'title' => 'Aerodynamic', 'duration' => 212, 'track_position' => 2, 'disk_number' => 1, 'isrc' => 'GBDUW0000054', 'artist' => $a],
            ]]),
            "api.deezer.com/album/{$id}" => Http::response([
                'id' => $id, 'title' => $title, 'upc' => $upc, 'label' => 'Daft Life', 'nb_tracks' => 2, 'duration' => 532, 'release_date' => '2001-03-07', 'record_type' => 'album',
                'cover_xl' => 'https://cdn-images.dzcdn.net/images/cover/dd/1000x1000-000000-80-0-0.jpg', 'genres' => ['data' => [['name' => 'Electro']]],
                'artist' => $a, 'contributors' => [$a], 'link' => "https://www.deezer.com/album/{$id}",
            ]),
        ];
    }
}
