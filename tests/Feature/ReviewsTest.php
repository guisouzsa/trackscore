<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\TrackReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_edit_and_delete_an_album_review_without_duplicates(): void
    {
        $user = User::factory()->create();
        $album = $this->makeAlbum('Discovery', 'Daft Punk');

        $this->actingAs($user)->post(route('reviews.store', $album), ['rating' => 4.5, 'comentario' => 'Clássico.'])->assertRedirect();
        $this->assertDatabaseHas('reviews', ['user_id' => $user->id, 'album_id' => $album->id, 'rating' => 4.5, 'body' => 'Clássico.']);
        $this->assertDatabaseHas('library_entries', ['user_id' => $user->id, 'album_id' => $album->id, 'status' => 'listened']);
        $this->assertDatabaseHas('activities', ['user_id' => $user->id, 'type' => 'review']);

        // reenviar edita em vez de duplicar
        $this->actingAs($user)->post(route('reviews.store', $album), ['rating' => 3, 'comentario' => 'Mudei de ideia.']);
        $this->assertSame(1, Review::count());
        $this->assertDatabaseHas('reviews', ['rating' => 3.0, 'body' => 'Mudei de ideia.']);

        $review = Review::first();
        $this->actingAs($user)->delete(route('reviews.destroy', $review))->assertRedirect(route('albums.show', $album->slug));
        $this->assertSame(0, Review::count());
        $this->assertDatabaseMissing('activities', ['type' => 'review']);
    }

    public function test_rating_scale_is_validated(): void
    {
        $user = User::factory()->create();
        $album = $this->makeAlbum();

        foreach ([0, 0.2, 5.5, 6, 10, -1, 'abc', 3.3] as $bad) {
            $this->actingAs($user)->post(route('reviews.store', $album), ['rating' => $bad])->assertSessionHasErrors('rating');
        }
        foreach ([0.5, 1, 2.5, 5] as $ok) {
            $this->actingAs($user)->post(route('reviews.store', $album), ['rating' => $ok])->assertSessionDoesntHaveErrors();
        }
        $this->assertSame(1, Review::count());
    }

    public function test_user_cannot_delete_someone_elses_review(): void
    {
        [$owner, $other] = User::factory()->count(2)->create();
        $album = $this->makeAlbum();
        $review = Review::create(['user_id' => $owner->id, 'album_id' => $album->id, 'rating' => 4]);

        $this->post(route('reviews.store', $album), ['rating' => 3])->assertRedirect('/login');
        $this->delete(route('reviews.destroy', $review))->assertRedirect('/login');
        $this->actingAs($other)->delete(route('reviews.destroy', $review))->assertForbidden();
        $this->assertSame(1, Review::count());
    }

    public function test_track_rating_is_independent_from_album_rating(): void
    {
        $user = User::factory()->create();
        $album = $this->makeAlbum('Discovery', 'Daft Punk', 2);
        $track = $album->tracks->first();

        $this->actingAs($user)->post(route('reviews.store', $album), ['rating' => 2]);
        $this->actingAs($user)->post(route('track_reviews.store', $track), ['rating' => 5, 'comentario' => 'A melhor.'])->assertRedirect();
        $this->actingAs($user)->post(route('track_reviews.store', $track), ['rating' => 4.5]);

        $this->assertSame(1, TrackReview::count());
        $this->assertDatabaseHas('track_reviews', ['user_id' => $user->id, 'track_id' => $track->id, 'rating' => 4.5]);
        $this->assertDatabaseHas('reviews', ['album_id' => $album->id, 'rating' => 2.0]);

        $this->actingAs($user)->get(route('tracks.show', $track->slug))->assertOk()->assertSee('Sua nota do álbum');
        $this->actingAs($user)->delete(route('track_reviews.destroy', TrackReview::first()))->assertRedirect();
        $this->assertSame(0, TrackReview::count());
    }

    public function test_average_needs_minimum_sample_and_pages_render(): void
    {
        $album = $this->makeAlbum('Discovery', 'Daft Punk');
        $users = User::factory()->count(2)->create();
        Review::create(['user_id' => $users[0]->id, 'album_id' => $album->id, 'rating' => 5, 'body' => 'Perfeito']);
        $this->get(route('albums.show', $album->slug))->assertOk()->assertSee('poucas para uma média')->assertSee('Perfeito');

        Review::create(['user_id' => $users[1]->id, 'album_id' => $album->id, 'rating' => 4]);
        $this->get(route('albums.show', $album->slug))->assertOk()->assertSee('4,5')->assertSee('2 avaliações da comunidade');
        $this->actingAs($users[0])->get(route('reviews.index'))->assertRedirect(route('profile.tab', [$users[0]->username, 'avaliacoes']));
        $this->actingAs($users[0])->get(route('profile.tab', [$users[0]->username, 'avaliacoes']))->assertOk()->assertSee('Discovery');
    }

    public function test_spoiler_reviews_are_hidden_behind_a_toggle_on_profiles(): void
    {
        $user = User::factory()->create();
        $album = $this->makeAlbum();
        Review::create(['user_id' => $user->id, 'album_id' => $album->id, 'rating' => 3, 'body' => 'O final é surpreendente', 'contains_spoilers' => true]);
        $this->get(route('profile.show', $user->username))->assertOk()->assertDontSee('O final é surpreendente')->assertSee('Contém spoilers');
    }

    public function test_review_text_is_escaped(): void
    {
        $user = User::factory()->create();
        $album = $this->makeAlbum();
        Review::create(['user_id' => $user->id, 'album_id' => $album->id, 'rating' => 3, 'body' => '<script>alert(1)</script>']);
        $this->get(route('albums.show', $album->slug))->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }
}
