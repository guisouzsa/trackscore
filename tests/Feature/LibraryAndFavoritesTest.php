<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryAndFavoritesTest extends TestCase
{
    use RefreshDatabase;

    public function test_library_statuses_can_be_set_changed_and_removed(): void
    {
        $user = User::factory()->create();
        $album = $this->makeAlbum();

        $this->actingAs($user)->post(route('library.set', $album), ['status' => 'want'])->assertRedirect();
        $this->assertDatabaseHas('library_entries', ['user_id' => $user->id, 'album_id' => $album->id, 'status' => 'want']);
        $this->actingAs($user)->post(route('library.set', $album), ['status' => 'listening']);
        $this->assertDatabaseCount('library_entries', 1);
        $this->actingAs($user)->post(route('library.set', $album), ['status' => 'invalido'])->assertSessionHasErrors('status');

        // /biblioteca agora redireciona para a aba Biblioteca do perfil
        $this->actingAs($user)->get(route('library.index', ['status' => 'listening']))->assertRedirect(route('profile.tab', [$user->username, 'biblioteca', 'status' => 'listening']));
        $this->actingAs($user)->get(route('profile.tab', [$user->username, 'biblioteca', 'status' => 'listening']))->assertOk()->assertSee('Discovery');
        $this->actingAs($user)->get(route('profile.tab', [$user->username, 'biblioteca', 'status' => 'want']))->assertOk()->assertSee('Nada encontrado')->assertDontSee('Discovery');
        $this->actingAs($user)->delete(route('library.remove', $album));
        $this->assertDatabaseCount('library_entries', 0);
    }

    public function test_favorites_for_albums_tracks_and_artists_are_unlimited_toggles(): void
    {
        $user = User::factory()->create();
        $albums = collect(range(1, 6))->map(fn ($i) => $this->makeAlbum("Álbum $i", 'Banda', 1));

        foreach ($albums as $a) $this->actingAs($user)->post(route('favorites.album', $a));
        $this->assertSame(6, $user->favoriteAlbums()->count()); // não há mais limite de 4

        $this->actingAs($user)->post(route('favorites.album', $albums[0])); // desfavorita
        $this->assertSame(5, $user->favoriteAlbums()->count());

        $track = $albums[1]->tracks->first();
        $this->actingAs($user)->post(route('favorites.track', $track));
        $this->actingAs($user)->post(route('favorites.artist', $albums[1]->artists->first()));
        $this->assertSame(1, $user->favoriteTracks()->count());
        $this->assertSame(1, $user->favoriteArtists()->count());

        $this->actingAs($user)->get(route('library.index', ['aba' => 'favoritos']))->assertRedirect(route('profile.tab', [$user->username, 'favoritos']));
        $this->actingAs($user)->get(route('profile.tab', [$user->username, 'favoritos']))->assertOk()->assertSee('Álbum 2');
    }

    public function test_only_four_highlights_and_only_for_favorites(): void
    {
        $user = User::factory()->create();
        $albums = collect(range(1, 5))->map(fn ($i) => $this->makeAlbum("Destaque $i", 'Banda'));

        $this->actingAs($user)->post(route('favorites.highlight', $albums[0]))->assertSessionHas('error'); // ainda não é favorito
        foreach ($albums as $a) {
            $this->actingAs($user)->post(route('favorites.album', $a));
            $this->actingAs($user)->post(route('favorites.highlight', $a));
        }
        $this->assertSame(4, $user->favoriteAlbums()->wherePivotNotNull('highlight_position')->count());
        $this->assertSame(5, $user->favoriteAlbums()->count());

        $this->get(route('profile.show', $user->username))->assertOk()->assertSee('Destaques')
            ->assertViewHas('highlights', fn ($h) => $h->count() === 4 && $h->pluck('title')->doesntContain('Destaque 5'));

        // liberar um espaço
        $this->actingAs($user)->post(route('favorites.highlight', $albums[0]));
        $this->actingAs($user)->post(route('favorites.highlight', $albums[4]));
        $this->assertSame(4, $user->favoriteAlbums()->wherePivotNotNull('highlight_position')->count());
    }

    public function test_actions_require_login(): void
    {
        $album = $this->makeAlbum();
        $this->post(route('library.set', $album), ['status' => 'want'])->assertRedirect('/login');
        $this->post(route('favorites.album', $album))->assertRedirect('/login');
    }
}
