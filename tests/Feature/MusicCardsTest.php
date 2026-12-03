<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\TrackReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MusicCardsTest extends TestCase
{
    use RefreshDatabase;

    private function albumReview(User $user, array $over = []): Review
    {
        $album = $this->makeAlbum('Discovery', 'Daft Punk', 0, ['cover_url' => 'https://cdn-images.dzcdn.net/images/cover/abc/500x500-000000-80-0-0.jpg']);
        return Review::create($over + ['user_id' => $user->id, 'album_id' => $album->id, 'rating' => 4.5, 'body' => 'Clássico absoluto.']);
    }

    public function test_owner_opens_album_card_editor_and_data_is_embedded_safely(): void
    {
        $user = User::factory()->create();
        $review = $this->albumReview($user, ['body' => '</script><script>alert(1)</script>']);

        $res = $this->actingAs($user)->get(route('cards.album', $review))->assertOk()->assertSee('Criar card')->assertSee('data-canvas', false);
        $res->assertDontSee('</script><script>alert(1)', false);   // JSON com escape de tags
        $res->assertSee('Discovery');
        $res->assertSee('"kind":"album"', false);
    }

    public function test_owner_opens_track_card_editor(): void
    {
        $user = User::factory()->create();
        $album = $this->makeAlbum('Discovery', 'Daft Punk', 2);
        $review = TrackReview::create(['user_id' => $user->id, 'track_id' => $album->tracks->first()->id, 'rating' => 5, 'body' => 'A melhor.']);

        $this->actingAs($user)->get(route('cards.track', $review))->assertOk()->assertSee('"kind":"track"', false);
    }

    public function test_only_the_author_can_open_the_editor(): void
    {
        $owner = User::factory()->create();
        $review = $this->albumReview($owner);

        $this->actingAs(User::factory()->create())->get(route('cards.album', $review))->assertForbidden();
        auth()->logout();   // o actingAs anterior continua valendo no mesmo teste
        $this->get(route('cards.album', $review))->assertRedirect(route('login'));
    }

    public function test_public_link_only_when_profile_shows_reviews(): void
    {
        $user = User::factory()->create();
        $review = $this->albumReview($user);
        $this->actingAs($user)->get(route('cards.album', $review))->assertSee('data-act="copy"', false);

        $user->update(['privacy' => ['reviews' => false]]);
        $this->actingAs($user)->get(route('cards.album', $review))->assertDontSee('data-act="copy"', false)->assertSee('link público fica indisponível');

        $user->update(['privacy' => null, 'is_private' => true]);
        $this->actingAs($user)->get(route('cards.album', $review))->assertDontSee('data-act="copy"', false);
    }

    private function prefs(array $over = []): array
    {
        return $over + ['template' => 'editorial', 'format' => 'post', 'bg' => 'solid', 'solid' => '#112233', 'coverSize' => 60, 'coverAlign' => 'left', 'shadow' => false, 'radius' => 12, 'font' => 'serif', 'scale' => 100, 'weight' => 'regular', 'align' => 'left', 'ratingStyle' => 'both', 'showBody' => true, 'showDate' => true, 'showUser' => false, 'showBrand' => true];
    }

    public function test_preferences_are_saved_loaded_and_reset(): void
    {
        $user = User::factory()->create();
        $review = $this->albumReview($user);

        $this->actingAs($user)->putJson(route('cards.prefs'), $this->prefs())->assertOk();
        $this->assertSame('editorial', $user->fresh()->card_prefs['template']);
        $this->actingAs($user)->get(route('cards.album', $review))->assertSee('"template":"editorial"', false);

        $this->actingAs($user)->deleteJson(route('cards.prefs.reset'))->assertOk();
        $this->assertNull($user->fresh()->card_prefs);
    }

    public function test_preferences_reject_values_outside_the_whitelist(): void
    {
        $user = User::factory()->create();
        foreach ([['template' => 'x'], ['format' => 'banner'], ['bg' => 'url(evil)'], ['solid' => 'red'], ['coverSize' => 500], ['font' => 'Comic'], ['scale' => 300], ['radius' => 99], ['showBrand' => 'maybe']] as $bad) {
            $this->actingAs($user)->putJson(route('cards.prefs'), $this->prefs($bad))->assertStatus(422);
        }
        $this->assertNull($user->fresh()->card_prefs);
        auth()->logout();
        $this->putJson(route('cards.prefs'), $this->prefs())->assertUnauthorized();
    }

    public function test_cover_proxy_only_serves_allowlisted_https_image_hosts(): void
    {
        Http::fake(['cdn-images.dzcdn.net/*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png'])]);

        $ok = $this->get(route('image.proxy', ['u' => 'https://cdn-images.dzcdn.net/images/cover/abc/500x500-000000-80-0-0.jpg']));
        $ok->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('Access-Control-Allow-Origin', '*');

        foreach ([
            'http://cdn-images.dzcdn.net/a.jpg',                    // não-https
            'https://evil.example.com/a.jpg',                       // host fora da lista
            'https://dzcdn.net.evil.com/a.jpg',                     // sufixo enganoso
            'https://user@cdn-images.dzcdn.net/a.jpg',              // credenciais na URL
            'https://cdn-images.dzcdn.net:8443/a.jpg',              // porta
            'https://127.0.0.1/a.jpg', 'file:///etc/passwd', '',
        ] as $u) {
            $this->get(route('image.proxy', ['u' => $u]))->assertNotFound();
        }
    }

    public function test_cover_proxy_rejects_non_image_and_failed_responses(): void
    {
        Http::fake(['cdn-images.dzcdn.net/html*' => Http::response('<html>', 200, ['Content-Type' => 'text/html']), 'cdn-images.dzcdn.net/svg*' => Http::response('<svg/>', 200, ['Content-Type' => 'image/svg+xml']), 'cdn-images.dzcdn.net/*' => Http::response('', 404)]);
        foreach (['html', 'svg', 'missing'] as $p) {
            $this->get(route('image.proxy', ['u' => "https://cdn-images.dzcdn.net/$p.jpg"]))->assertNotFound();
        }
    }

    public function test_entry_points_show_create_card_to_the_author(): void
    {
        $user = User::factory()->create();
        $review = $this->albumReview($user);
        $this->actingAs($user)->get(route('albums.show', $review->album->slug))->assertSee(route('cards.album', $review), false);
    }
}
