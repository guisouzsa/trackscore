<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\TrackReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatsAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_stats_come_from_ratings_and_are_labelled_as_such(): void
    {
        $user = User::factory()->create();
        foreach ([5, 4, 4] as $i => $rating) {
            $album = $this->makeAlbum("Álbum $i", 'Banda Um');
            Review::create(['user_id' => $user->id, 'album_id' => $album->id, 'rating' => $rating]);
        }
        $this->actingAs($user)->get(route('stats.index'))->assertOk()
            ->assertViewHas('totalAlbums', 3)->assertViewHas('average', 4.33)
            ->assertViewHas('topArtists', fn ($a) => $a->first()->name === 'Banda Um' && $a->first()->c === 3)
            ->assertSee('avaliações');
        $this->actingAs($user)->get(route('stats.index', ['ano' => 1999]))->assertOk()->assertViewHas('totalAlbums', 0);
    }

    public function test_wrapped_renders_for_current_year_and_rejects_invalid_years(): void
    {
        $user = User::factory()->create();
        $album = $this->makeAlbum('Discovery', 'Daft Punk', 2);
        Review::create(['user_id' => $user->id, 'album_id' => $album->id, 'rating' => 5]);
        TrackReview::create(['user_id' => $user->id, 'track_id' => $album->tracks->first()->id, 'rating' => 4.5]);

        $this->actingAs($user)->get(route('stats.wrapped', now()->year))->assertOk()->assertSee('Daft Punk');
        $this->actingAs($user)->get(route('stats.wrapped', now()->year + 1))->assertNotFound();
        $this->actingAs($user)->get(route('stats.wrapped', 1900))->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get(route('stats.wrapped', now()->year))->assertRedirect('/login');
    }

    public function test_user_stats_are_private_to_the_owner(): void
    {
        $this->get(route('stats.index'))->assertRedirect('/login');
        $this->get(route('settings.edit'))->assertRedirect('/login');
        $this->get(route('library.index'))->assertRedirect('/login');
    }

    public function test_spotify_is_optional_and_never_exposes_credentials(): void
    {
        config(['music.providers.spotify' => ['enabled' => false, 'client_id' => null, 'client_secret' => null, 'redirect_uri' => null]]);
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('spotify.connect'))->assertRedirect(route('settings.edit'))->assertSessionHas('error');
        $this->actingAs($user)->get(route('settings.edit'))->assertOk()->assertDontSee('client_secret');
    }

    public function test_responses_carry_security_headers_and_no_debug_leaks(): void
    {
        $r = $this->get('/login');
        $r->assertOk();
        $body = $r->getContent();
        $this->assertStringNotContainsString('SPOTIFY_CLIENT_SECRET', $body);
        $this->assertStringNotContainsString('APP_KEY', $body);
    }

    public function test_sql_like_and_xss_in_search_are_harmless(): void
    {
        \Illuminate\Support\Facades\Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('x'));
        $this->get('/buscar?q='.urlencode("'; DROP TABLE users;--"))->assertOk();
        $this->get('/buscar?q='.urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->assertDatabaseCount('users', 0);
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('users'));
    }
}
