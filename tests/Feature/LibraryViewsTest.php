<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryViewsTest extends TestCase
{
    use RefreshDatabase;

    private function seedReviews(User $u): void
    {
        foreach ([['Zebra', 5, 2], ['Alfa', 3, 40], ['Meio', 4, 200]] as [$title, $rating, $daysAgo]) {
            $album = $this->makeAlbum($title, 'Artista');
            $r = Review::create(['user_id' => $u->id, 'album_id' => $album->id, 'rating' => $rating, 'body' => "Sobre $title"]);
            $r->forceFill(['created_at' => now()->subDays($daysAgo)])->save();
        }
    }

    public function test_period_filter_limits_by_review_date(): void
    {
        $u = User::factory()->create(); $this->seedReviews($u);
        $r = $this->actingAs($u)->get(route('profile.tab', [$u->username, 'albuns', 'periodo' => '7d']));
        $r->assertOk()->assertSee('Zebra')->assertDontSee('Alfa')->assertDontSee('Meio');
        $this->actingAs($u)->get(route('profile.tab', [$u->username, 'albuns', 'periodo' => '90d']))->assertSee('Zebra')->assertSee('Alfa')->assertDontSee('Meio');
        $this->actingAs($u)->get(route('profile.tab', [$u->username, 'albuns']))->assertSee('Meio');
    }

    public function test_custom_range_and_invalid_values_are_safe(): void
    {
        $u = User::factory()->create(); $this->seedReviews($u);
        $from = now()->subDays(60)->toDateString(); $to = now()->subDays(20)->toDateString();
        $this->actingAs($u)->get(route('profile.tab', [$u->username, 'albuns', 'periodo' => 'custom', 'de' => $from, 'ate' => $to]))->assertSee('Alfa')->assertDontSee('Zebra')->assertDontSee('Meio');
        $this->actingAs($u)->get(route('profile.tab', [$u->username, 'albuns', 'periodo' => "x'; drop", 'de' => 'lixo', 'vista' => 'xyz', 'ordem' => 'nope']))->assertOk()->assertSee('Zebra');
    }

    public function test_alphabetical_order_and_views(): void
    {
        $u = User::factory()->create(); $this->seedReviews($u);
        $this->actingAs($u)->get(route('profile.tab', [$u->username, 'albuns', 'ordem' => 'alfabetica', 'vista' => 'lista']))->assertSeeInOrder(['Alfa', 'Meio', 'Zebra'])->assertSee('rank-list', false);
        $this->actingAs($u)->get(route('profile.tab', [$u->username, 'albuns', 'vista' => 'ranking']))->assertSeeInOrder(['Zebra', 'Meio', 'Alfa'])->assertSee('is-ranking', false);
        $this->actingAs($u)->get(route('profile.tab', [$u->username, 'albuns', 'vista' => 'grade']))->assertSee('cover-hover', false);
    }
}
