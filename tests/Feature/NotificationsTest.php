<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use App\Notifications\SocialNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function notice(User $to, User $from, string $text = 'Olá', string $category = 'avaliacoes', string $kind = 'like'): \Illuminate\Notifications\DatabaseNotification
    {
        $before = $to->notifications()->pluck('id');
        $to->notify(new SocialNotice($kind, $from, $text, '/destino', $category));
        return $to->notifications()->whereNotIn('id', $before)->firstOrFail();
    }

    public function test_endpoints_require_authentication(): void
    {
        $this->getJson(route('notifications.list'))->assertUnauthorized();
        $this->getJson(route('notifications.summary'))->assertUnauthorized();
        $this->postJson(route('notifications.read'))->assertUnauthorized();
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_list_is_isolated_per_user_and_paginates_by_cursor(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        for ($i = 1; $i <= 20; $i++) $this->notice($a, $b, "Para A $i");
        $this->notice($b, $a, 'Segredo de B');

        $first = $this->actingAs($a)->getJson(route('notifications.list'))->assertOk();
        $this->assertCount(15, $first->json('items'));
        $this->assertNotNull($first->json('next'));
        $this->assertSame(20, $first->json('unread'));
        $this->assertStringNotContainsString('Segredo de B', $first->getContent());

        $second = $this->actingAs($a)->getJson(route('notifications.list', ['cursor' => $first->json('next')]))->assertOk();
        $this->assertCount(5, $second->json('items'));
        $this->assertNull($second->json('next'));
        $ids = array_merge(array_column($first->json('items'), 'id'), array_column($second->json('items'), 'id'));
        $this->assertCount(20, array_unique($ids)); // sem repetição entre páginas
    }

    public function test_filters_unread_and_category(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $read = $this->notice($a, $b, 'lida', 'listas');
        $read->markAsRead();
        $this->notice($a, $b, 'não lida de seguidor', 'seguidores', 'follow');
        $this->notice($a, $b, 'não lida de avaliação', 'avaliacoes');

        $this->assertCount(2, $this->actingAs($a)->getJson(route('notifications.list', ['tab' => 'nao-lidas']))->json('items'));
        $only = $this->actingAs($a)->getJson(route('notifications.list', ['categoria' => 'seguidores']))->json('items');
        $this->assertCount(1, $only);
        $this->assertSame('seguidores', $only[0]['category']);
        $this->actingAs($a)->getJson(route('notifications.list', ['categoria' => 'invalida']))->assertUnprocessable();
    }

    public function test_mark_read_and_delete_work_and_cannot_touch_other_users(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $mine = $this->notice($a, $b);
        $theirs = $this->notice($b, $a);

        $this->actingAs($a)->postJson(route('notifications.read-one', $mine->id))->assertOk()->assertJson(['ok' => true, 'unread' => 0]);
        $this->assertNotNull($mine->fresh()->read_at);

        // id alheio: 404 e nada muda
        $this->actingAs($a)->postJson(route('notifications.read-one', $theirs->id))->assertNotFound();
        $this->actingAs($a)->deleteJson(route('notifications.destroy', $theirs->id))->assertNotFound();
        $this->assertNull($theirs->fresh()->read_at);
        $this->assertNotNull($theirs->fresh());

        $this->actingAs($a)->deleteJson(route('notifications.destroy', $mine->id))->assertOk();
        $this->assertSame(0, $a->notifications()->count());
        $this->assertSame(1, $b->notifications()->count());
    }

    public function test_mark_all_read_only_affects_the_authenticated_user(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $this->notice($a, $b); $this->notice($a, $b, 'outra');
        $this->notice($b, $a);

        $this->actingAs($a)->postJson(route('notifications.read'))->assertOk()->assertJson(['unread' => 0]);
        $this->assertSame(0, $a->unreadNotifications()->count());
        $this->assertSame(1, $b->unreadNotifications()->count());
    }

    public function test_summary_is_minimal_and_returns_304_when_nothing_changed(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $n = $this->notice($a, $b);

        $res = $this->actingAs($a)->getJson(route('notifications.summary'))->assertOk()->assertJson(['unread' => 1, 'latest' => $n->id]);
        $this->assertSame(['latest', 'unread'], collect($res->json())->keys()->sort()->values()->all()); // sem texto/dados privados
        $etag = $res->headers->get('ETag');

        $this->actingAs($a)->getJson(route('notifications.summary'), ['If-None-Match' => $etag])->assertStatus(304);

        $this->notice($a, $b, 'nova');
        $this->actingAs($a)->getJson(route('notifications.summary'), ['If-None-Match' => $etag])->assertOk(); // mudou → corpo novo
    }

    public function test_events_never_notify_yourself_and_are_deduplicated(): void
    {
        [$author, $fan] = User::factory()->count(2)->create();
        $review = Review::create(['user_id' => $author->id, 'album_id' => $this->makeAlbum()->id, 'rating' => 4, 'body' => 'x']);

        // curtir / descurtir / curtir de novo → uma só notificação não lida
        $this->actingAs($fan)->post(route('reviews.like', $review));
        $this->actingAs($fan)->post(route('reviews.like', $review));
        $this->actingAs($fan)->post(route('reviews.like', $review));
        $this->assertSame(1, $author->notifications()->count());

        // o autor curtindo a própria avaliação não gera nada
        $this->actingAs($author)->post(route('reviews.like', $review));
        $this->assertSame(1, $author->notifications()->count());
        $this->assertSame(0, $fan->notifications()->count());
    }

    public function test_comment_like_and_mentions_create_notifications_with_categories(): void
    {
        [$author, $fan, $third] = User::factory()->count(3)->create();
        $review = Review::create(['user_id' => $author->id, 'album_id' => $this->makeAlbum()->id, 'rating' => 4, 'body' => 'x']);

        $this->actingAs($fan)->post(route('reviews.comment', $review), ['body' => 'Concordo, @'.$third->username.' veja isso!']);
        $this->assertSame(['comment'], $author->notifications->pluck('data.kind')->all());
        $mention = $third->notifications()->first();
        $this->assertSame('mention', $mention->data['kind']);
        $this->assertSame('mencoes', $mention->data['category']);

        // curtir comentário
        $comment = $review->comments()->first();
        $this->actingAs($author)->post(route('comments.like', $comment))->assertRedirect();
        $this->assertSame(1, $fan->notifications()->where('data->kind', 'comment_like')->count());
        $this->actingAs($fan)->post(route('comments.like', $comment)); // curtir o próprio: não notifica
        $this->assertSame(1, $fan->notifications()->count());

        // mencionar a si mesmo não gera notificação
        $this->actingAs($fan)->post(route('reviews.comment', $review), ['body' => 'eu mesmo @'.$fan->username]);
        $this->assertSame(1, $fan->notifications()->count());
    }

    public function test_notification_page_renders_and_payload_is_lean(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $this->notice($a, $b, 'Texto da notificação');
        $this->actingAs($a)->get(route('notifications.index'))->assertOk()->assertSee('Texto da notificação')->assertSee('data-notifications', false);

        $keys = array_keys($a->notifications()->first()->data);
        sort($keys);
        $this->assertSame(['actor_avatar', 'actor_id', 'actor_name', 'actor_username', 'category', 'kind', 'text', 'url'], $keys);
    }

    public function test_layout_ships_toast_confirm_and_notification_infrastructure(): void
    {
        $a = User::factory()->create();
        $this->actingAs($a)->get(route('notifications.index'))->assertOk()
            ->assertSee('data-toasts', false)->assertSee('id="confirm-dialog"', false)
            ->assertSee('name="csrf-token"', false)->assertSee('data-notif-panel', false);
    }

    public function test_prune_removes_only_old_notifications(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $recentUnread = $this->notice($a, $b, 'recente');
        $oldRead = $this->notice($a, $b, 'antiga lida');
        $oldRead->forceFill(['read_at' => now()->subDays(120), 'created_at' => now()->subDays(120)])->save();
        $oldUnread = $this->notice($a, $b, 'antiga não lida (100 dias)');
        $oldUnread->forceFill(['created_at' => now()->subDays(100)])->save();
        $ancient = $this->notice($a, $b, 'muito antiga');
        $ancient->forceFill(['created_at' => now()->subDays(400)])->save();

        $this->artisan('notifications:prune')->assertSuccessful();
        $left = $a->notifications()->pluck('id')->all();
        $this->assertContains($recentUnread->id, $left);
        $this->assertContains($oldUnread->id, $left);       // não lida de 100 dias é mantida
        $this->assertNotContains($oldRead->id, $left);
        $this->assertNotContains($ancient->id, $left);
    }

    public function test_platform_announcement_reaches_everyone_without_actor(): void
    {
        $users = User::factory()->count(2)->create();
        $this->artisan('notifications:announce', ['text' => 'Nova versão no ar', '--url' => '/'])->assertSuccessful();
        foreach ($users as $u) {
            $n = $u->notifications()->first();
            $this->assertSame('plataforma', $n->data['category']);
            $this->assertNull($n->data['actor_id']);
        }
        $this->artisan('notifications:announce', ['text' => 'x', '--url' => 'https://evil.test'])->assertFailed(); // só caminhos internos
    }
}
