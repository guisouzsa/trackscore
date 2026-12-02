<?php

namespace Tests\Feature;

use App\Models\MusicList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_edit_and_delete_list(): void
    {
        $user = User::factory()->create();
        $resp = $this->actingAs($user)->post(route('lists.store'), ['title' => 'Melhores de 2026', 'description' => 'Meus favoritos', 'is_public' => 1]);
        $list = MusicList::firstOrFail();
        $resp->assertRedirect(route('lists.show', [$user->username, 'melhores-de-2026']));
        $this->assertDatabaseHas('activities', ['type' => 'list', 'subject_id' => $list->id]);

        // mesmo nome gera slug diferente
        $this->actingAs($user)->post(route('lists.store'), ['title' => 'Melhores de 2026']);
        $this->assertSame(['melhores-de-2026', 'melhores-de-2026-2'], MusicList::orderBy('id')->pluck('slug')->all());

        $this->actingAs($user)->put(route('lists.update', $list), ['title' => 'Top 2026', 'is_public' => 0])->assertRedirect();
        $list->refresh();
        $this->assertSame('Top 2026', $list->title);
        $this->assertFalse($list->is_public);
        $this->actingAs($user)->post(route('lists.store'), ['title' => ''])->assertSessionHasErrors('title');

        $this->actingAs($user)->delete(route('lists.destroy', $list))->assertRedirect(route('lists.index'));
        $this->assertDatabaseMissing('music_lists', ['id' => $list->id]);
    }

    public function test_add_remove_and_reorder_items(): void
    {
        $user = User::factory()->create();
        $list = MusicList::create(['user_id' => $user->id, 'title' => 'Lista', 'slug' => 'lista', 'is_public' => true]);
        $albums = [$this->makeAlbum('A1', 'X', 1), $this->makeAlbum('A2', 'X'), $this->makeAlbum('A3', 'X')];

        foreach ($albums as $a) $this->actingAs($user)->post(route('lists.items.add', $list), ['type' => 'album', 'slug' => $a->slug]);
        $this->actingAs($user)->post(route('lists.items.add', $list), ['type' => 'album', 'slug' => $albums[0]->slug])->assertSessionHas('error'); // duplicado
        $this->actingAs($user)->post(route('lists.items.add', $list), ['type' => 'track', 'slug' => $albums[0]->tracks->first()->slug]);
        $this->assertSame(3, $list->albums()->count());
        $this->assertSame(1, $list->tracks()->count());
        $this->assertSame(['A1', 'A2', 'A3'], $list->albums()->pluck('title')->all());

        $this->actingAs($user)->post(route('lists.items.move', [$list, 'album', $albums[2]->id]), ['direction' => 'up']);
        $this->assertSame(['A1', 'A3', 'A2'], $list->fresh()->albums()->pluck('title')->all());
        $this->actingAs($user)->post(route('lists.items.move', [$list, 'album', $albums[2]->id]), ['direction' => 'up']);
        $this->assertSame(['A3', 'A1', 'A2'], $list->fresh()->albums()->pluck('title')->all());
        $this->actingAs($user)->post(route('lists.items.move', [$list, 'album', $albums[2]->id]), ['direction' => 'up']); // já é o primeiro
        $this->assertSame(['A3', 'A1', 'A2'], $list->fresh()->albums()->pluck('title')->all());

        $this->actingAs($user)->delete(route('lists.items.remove', [$list, 'album', $albums[1]->id]));
        $this->assertSame(2, $list->albums()->count());

        $this->get(route('lists.show', [$user->username, 'lista']))->assertOk()->assertSee('A3')->assertSee('Faixa 1');
    }

    public function test_private_lists_and_management_are_protected(): void
    {
        [$owner, $other] = User::factory()->count(2)->create();
        $list = MusicList::create(['user_id' => $owner->id, 'title' => 'Segredo', 'slug' => 'segredo', 'is_public' => false]);
        $album = $this->makeAlbum();

        $this->get(route('lists.show', [$owner->username, 'segredo']))->assertForbidden();
        $this->actingAs($other)->get(route('lists.show', [$owner->username, 'segredo']))->assertForbidden();
        $this->actingAs($owner)->get(route('lists.show', [$owner->username, 'segredo']))->assertOk()->assertSee('privada');

        $this->actingAs($other)->put(route('lists.update', $list), ['title' => 'Hackeada'])->assertForbidden();
        $this->actingAs($other)->delete(route('lists.destroy', $list))->assertForbidden();
        $this->actingAs($other)->post(route('lists.items.add', $list), ['type' => 'album', 'slug' => $album->slug])->assertForbidden();
        $this->actingAs($other)->get(route('lists.edit', $list))->assertForbidden();
        $this->assertSame('Segredo', $list->fresh()->title);

        // listas privadas não aparecem nas listagens públicas nem na busca
        $this->actingAs($other)->get(route('lists.index'))->assertDontSee('Segredo');
    }

    public function test_item_type_is_validated(): void
    {
        $user = User::factory()->create();
        $list = MusicList::create(['user_id' => $user->id, 'title' => 'L', 'slug' => 'l', 'is_public' => true]);
        $this->actingAs($user)->post(route('lists.items.add', $list), ['type' => 'artist', 'slug' => 'x'])->assertSessionHasErrors('type');
        $this->actingAs($user)->post(route('lists.items.add', $list), ['type' => 'album', 'slug' => 'nao-existe'])->assertNotFound();
        $this->actingAs($user)->delete(route('lists.items.remove', [$list, 'playlist', 1]))->assertNotFound();
    }
}
