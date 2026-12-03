<?php

namespace Tests\Feature;

use App\Models\MusicList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Marcação que liga o sistema de proteção (comportamento de navegador é validado à parte, em Chrome). */
class UnsavedGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_layout_ships_both_dialogs_and_user_meta(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('lists.index'))->assertOk()
            ->assertSee('id="unsaved-dialog"', false)->assertSee('Você tem alterações não salvas.')->assertSee('Salvar e sair')->assertSee('Descartar alterações')->assertSee('Continuar editando')
            ->assertSee('id="confirm-dialog"', false)->assertSee('name="ts-user" content="'.$u->id.'"', false);
    }

    public function test_editors_are_marked_for_protection(): void
    {
        $u = User::factory()->create(); $a = $this->makeAlbum('Disco');
        $this->actingAs($u)->get(route('lists.create'))->assertOk()->assertSee('data-guard="Nova lista"', false)->assertSee('data-draft', false);
        $list = MusicList::create(['user_id' => $u->id, 'title' => 'L', 'slug' => 'l', 'is_public' => true]);
        $this->get(route('lists.edit', $list))->assertSee('data-guard="Edição da lista"', false);
        $this->get(route('albums.show', $a->slug))->assertSee('data-guard="Avaliação do álbum"', false);
        $this->get(route('settings.edit'))->assertSee('data-pe-form', false)->assertSee('data-guard="Senha"', false);
    }

    public function test_destructive_confirmations_explain_the_impact(): void
    {
        $u = User::factory()->create(); $a = $this->makeAlbum('Disco');
        \App\Models\Review::create(['user_id' => $u->id, 'album_id' => $a->id, 'rating' => 4]);
        $this->actingAs($u)->get(route('albums.show', $a->slug))->assertSee('removidas permanentemente', false);
        \App\Models\SpotifyConnection::create(['user_id' => $u->id, 'access_token' => 't', 'expires_at' => now()->addHour()]);
        $this->get(route('settings.edit'))->assertSee('não são afetados', false);
    }
}
