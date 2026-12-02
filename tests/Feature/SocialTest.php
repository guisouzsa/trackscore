<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\MusicList;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialTest extends TestCase
{
    use RefreshDatabase;

    public function test_follow_and_unfollow_with_notification_and_no_self_follow(): void
    {
        [$a, $b] = User::factory()->count(2)->create();

        $this->actingAs($a)->post(route('follow', $b->username))->assertRedirect();
        $this->actingAs($a)->post(route('follow', $b->username)); // idempotente
        $this->assertSame(1, $a->following()->count());
        $this->assertSame(1, $b->followers()->count());
        $this->assertSame(1, $b->notifications()->count());
        $this->assertStringContainsString('começou a seguir', $b->notifications()->first()->data['text']);

        $this->actingAs($a)->post(route('follow', $a->username))->assertStatus(422);
        $this->actingAs($a)->delete(route('unfollow', $b->username));
        $this->assertSame(0, $a->following()->count());

        $this->get(route('profile.connections', [$b->username, 'seguidores']))->assertOk();
    }

    public function test_like_toggle_notifies_the_author_but_not_yourself(): void
    {
        [$author, $fan] = User::factory()->count(2)->create();
        $album = $this->makeAlbum();
        $review = Review::create(['user_id' => $author->id, 'album_id' => $album->id, 'rating' => 5, 'body' => 'Top']);

        $this->actingAs($fan)->post(route('reviews.like', $review));
        $this->assertSame(1, $review->likes()->count());
        $this->assertSame(1, $author->notifications()->count());

        $this->actingAs($fan)->post(route('reviews.like', $review)); // descurtir
        $this->assertSame(0, $review->likes()->count());

        $this->actingAs($author)->post(route('reviews.like', $review));
        $this->assertSame(1, $author->notifications()->count()); // curtir a própria não notifica
    }

    public function test_comments_replies_notifications_and_moderation(): void
    {
        [$author, $fan, $stranger] = User::factory()->count(3)->create();
        $album = $this->makeAlbum();
        $review = Review::create(['user_id' => $author->id, 'album_id' => $album->id, 'rating' => 4, 'body' => 'Bom']);

        $this->actingAs($fan)->post(route('reviews.comment', $review), ['body' => 'Concordo!'])->assertRedirect();
        $comment = Comment::first();
        $this->assertSame($review->id, $comment->commentable_id);
        $this->assertSame('review', $comment->commentable_type);
        $this->assertSame(1, $author->notifications()->count());

        $this->actingAs($author)->post(route('reviews.comment', $review), ['body' => 'Valeu', 'parent_id' => $comment->id]);
        $this->assertSame(1, $fan->notifications()->count()); // resposta notifica quem comentou
        $this->assertSame(1, Comment::whereNotNull('parent_id')->count());

        // resposta a resposta é recusada (apenas um nível)
        $reply = Comment::whereNotNull('parent_id')->first();
        $this->actingAs($fan)->post(route('reviews.comment', $review), ['body' => 'x', 'parent_id' => $reply->id])->assertStatus(422);

        $this->actingAs($stranger)->delete(route('comments.destroy', $comment))->assertForbidden();
        $this->actingAs($fan)->post(route('reviews.comment', $review), ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($fan)->post(route('reviews.comment', $review), ['body' => str_repeat('a', 1001)])->assertSessionHasErrors('body');

        $this->get(route('albums.show', $album->slug))->assertOk()->assertSee('Concordo!')->assertSee('Valeu');

        $this->actingAs($author)->delete(route('comments.destroy', $comment))->assertRedirect(); // dono da avaliação modera
        $this->assertSame(0, Comment::count());              // a resposta vai junto (cascade)
    }

    public function test_notifications_page_lists_and_marks_as_read(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $this->actingAs($a)->post(route('follow', $b->username));

        $this->actingAs($b)->get(route('notifications.index'))->assertOk()->assertSee('começou a seguir você')->assertSee('nova');
        $this->actingAs($b)->post(route('notifications.read'));
        $this->assertSame(0, $b->unreadNotifications()->count());
    }

    public function test_feed_shows_followed_users_activity_only(): void
    {
        [$me, $friend, $stranger] = User::factory()->count(3)->create();
        $album = $this->makeAlbum('Álbum do Amigo', 'Banda');
        $other = $this->makeAlbum('Álbum do Estranho', 'Outra');
        $me->following()->attach($friend->id);

        $this->actingAs($friend)->post(route('reviews.store', $album), ['rating' => 4, 'comentario' => 'Curti']);
        $this->actingAs($stranger)->post(route('reviews.store', $other), ['rating' => 2]);

        \Illuminate\Support\Facades\Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('x'));
        $this->actingAs($me)->get('/')->assertOk()->assertSee('Álbum do Amigo')->assertDontSee('Álbum do Estranho');
    }

    public function test_list_likes_and_comments_respect_privacy(): void
    {
        [$owner, $fan] = User::factory()->count(2)->create();
        $private = MusicList::create(['user_id' => $owner->id, 'title' => 'Privada', 'slug' => 'privada', 'is_public' => false]);
        $public = MusicList::create(['user_id' => $owner->id, 'title' => 'Pública', 'slug' => 'publica', 'is_public' => true]);

        $this->actingAs($fan)->post(route('lists.like', $private))->assertForbidden();
        $this->actingAs($fan)->post(route('lists.comment', $private), ['body' => 'oi'])->assertForbidden();
        $this->actingAs($fan)->post(route('lists.like', $public))->assertRedirect();
        $this->actingAs($fan)->post(route('lists.comment', $public), ['body' => 'Boa lista'])->assertRedirect();
        $this->assertSame(1, $public->likes()->count());
        $this->assertSame(2, $owner->notifications()->count());
    }

    public function test_social_actions_are_rate_limited(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $codes = [];
        for ($i = 0; $i < 65; $i++) $codes[] = $this->actingAs($a)->post(route('follow', $b->username))->getStatusCode();
        $this->assertContains(429, $codes);
    }
}
