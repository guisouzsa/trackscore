<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_see_the_public_home_even_when_music_sources_are_down(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('offline'));

        $this->get('/')->assertOk()->assertSee('Your music')->assertSee('Fontes musicais indisponíveis');
        $this->get('/login')->assertOk()->assertSee('Entrar');
    }

    public function test_protected_pages_redirect_visitors_to_login(): void
    {
        foreach (['/biblioteca', '/avaliacoes', '/estatisticas', '/configuracoes', '/notificacoes', '/listas/nova'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_unknown_page_renders_friendly_404(): void
    {
        $this->get('/albuns/nao-existe')->assertNotFound()->assertSee('Não encontramos essa página');
    }
}
