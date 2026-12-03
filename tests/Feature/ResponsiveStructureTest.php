<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Garante a estrutura que o CSS/JS responsivo usa (o comportamento visual é verificado por screenshots/medições). */
class ResponsiveStructureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*' => Http::response('', 500)]); // fontes externas indisponíveis: a página deve renderizar mesmo assim
    }

    public function test_every_page_declares_viewport_and_safe_area_support(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('name="viewport"', false)->assertSee('viewport-fit=cover', false);
    }

    public function test_logged_in_layout_has_top_navbar_and_mobile_bottom_nav_with_notifications(): void
    {
        $user = User::factory()->create();
        $res = $this->actingAs($user)->get(route('home'))->assertOk();
        $res->assertSee('class="top-nav"', false)                  // navbar (desktop/tablet paisagem)
            ->assertSee('class="bottom-nav"', false)               // navegação inferior (celular/tablet retrato)
            ->assertSee('data-notif-btn', false)                   // o sino fica no topo, ao lado da foto, e abre o painel
            ->assertSee('data-notif-badge', false)
            ->assertDontSee('class="sidebar"', false);             // sem barra lateral
        // 5 destinos na barra inferior: Início, Explorar, Biblioteca, Colagens, Perfil
        $this->assertSame(5, preg_match_all('/<(?:a|button)[^>]*>(?:<svg.*?<\/svg>)?\s*(?:Início|Explorar|Biblioteca|Colagens|Perfil)\b/s', $this->bottomNav($res->getContent())));
        $res->assertSee('data-toasts', false)->assertSee('id="confirm-dialog"', false);
    }

    public function test_guest_bottom_nav_and_landing_use_only_real_content(): void
    {
        $res = $this->get(route('home'))->assertOk();
        $res->assertSee('class="lp-hero"', false)->assertSee('Criar conta grátis')->assertSee('Conectar o Spotify é opcional');
        $res->assertDontSee('data-notif-trigger', false);
        // sem números/depoimentos fabricados
        $res->assertDontSee('milhões')->assertDontSee('★★★★★ "')->assertDontSee('depoimento');
        $res->assertDontSee('class="sidebar"', false);
    }

    public function test_landing_example_review_is_a_real_published_review(): void
    {
        $user = User::factory()->create(['username' => 'autora']);
        $album = $this->makeAlbum('Disco Real', 'Banda Real');
        Review::create(['user_id' => $user->id, 'album_id' => $album->id, 'rating' => 4, 'body' => 'Comentário genuíno da comunidade']);

        $this->get(route('home'))->assertOk()->assertSee('Comentário genuíno da comunidade')->assertSee('Este exemplo é uma avaliação real');
    }

    public function test_profile_side_cards_are_collapsible_sections_for_mobile(): void
    {
        $user = User::factory()->create();
        $album = $this->makeAlbum();
        $user->favoriteAlbums()->attach($album->id);

        $this->actingAs($user)->get(route('profile.show', $user->username))->assertOk()
            ->assertSee('<details class="aside-card fold"', false)->assertSee('Favoritos');
    }

    private function bottomNav(string $html): string
    {
        preg_match('/<nav class="bottom-nav".*?<\/nav>/s', $html, $m);
        return $m[0] ?? '';
    }
}
