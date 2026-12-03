<?php

namespace Tests\Feature;

use App\Models\SpotifyConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SpotifyStatsTabTest extends TestCase
{
    use RefreshDatabase;

    public function test_stats_tab_renders_for_a_connected_account_without_leaking_tokens(): void
    {
        Http::fake(['*' => Http::response(['items' => []], 200)]);
        $user = User::factory()->create();
        SpotifyConnection::create([
            'user_id' => $user->id, 'spotify_user_id' => 'sp1', 'access_token' => 'SEGREDO-ACCESS', 'refresh_token' => 'SEGREDO-REFRESH',
            'expires_at' => now()->addHour(), 'scope' => 'user-top-read', 'last_synced_at' => now(),
        ]);

        $res = $this->actingAs($user)->get(route('profile.tab', [$user->username, 'estatisticas']))->assertOk();
        $res->assertSee('Última sincronização');
        $this->assertStringNotContainsString('SEGREDO', $res->getContent());
        $this->assertNotSame('SEGREDO-ACCESS', \DB::table('spotify_connections')->value('access_token')); // criptografado em repouso
    }

    public function test_weekly_view_counts_only_plays_from_the_last_seven_days(): void
    {
        $item = fn (string $name, string $artist, $when) => ['played_at' => $when->toIso8601String(), 'track' => [
            'name' => $name, 'artists' => [['name' => $artist]], 'album' => ['images' => []], 'external_urls' => ['spotify' => 'https://open.spotify.com/track/'.$name]]];
        Http::fake([
            '*/me/player/recently-played*' => Http::response(['items' => [
                $item('Faixa A', 'Artista X', now()->subDay()), $item('Faixa A', 'Artista X', now()->subDays(2)),
                $item('Faixa B', 'Artista Y', now()->subDays(3)), $item('Antiga', 'Artista Z', now()->subDays(20)),
            ]]),
            '*' => Http::response(['items' => []]),
        ]);
        $user = User::factory()->create();
        SpotifyConnection::create(['user_id' => $user->id, 'spotify_user_id' => 'sp', 'access_token' => 'a', 'refresh_token' => 'r', 'expires_at' => now()->addHour(), 'scope' => 'x']);

        $res = $this->actingAs($user)->get(route('profile.tab', [$user->username, 'estatisticas', 'periodo' => 'week']))->assertOk();
        $res->assertSee('Semanal')->assertSee('Artistas da semana')->assertSee('Artista X')->assertSee('Faixa A')
            ->assertDontSee('Artista Z')->assertDontSee('parcial'); // só 4 itens: a semana está completa
    }

    private function connect(User $user, string $scope = 'user-top-read user-read-currently-playing'): void
    {
        SpotifyConnection::create(['user_id' => $user->id, 'spotify_user_id' => 'sp', 'access_token' => 'a', 'refresh_token' => 'r', 'expires_at' => now()->addHour(), 'scope' => $scope]);
    }

    public function test_profile_shows_only_now_playing_and_no_top_cards(): void
    {
        Http::fake(['*/me/player/currently-playing*' => Http::response(['is_playing' => true, 'item' => [
            'name' => 'Musica Tocando', 'artists' => [['name' => 'Banda Y']], 'album' => ['images' => []], 'external_urls' => ['spotify' => 'https://open.spotify.com/track/1']]])]);
        $user = User::factory()->create();
        $this->connect($user);

        $this->actingAs($user)->get(route('profile.show', $user->username))->assertOk()
            ->assertSee('Ouvindo agora')->assertSee('Musica Tocando')->assertSee('Banda Y')
            ->assertDontSee('Artista mais ouvido')->assertDontSee('Faixa mais ouvida');
    }

    public function test_now_playing_idle_old_scope_and_privacy(): void
    {
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $this->connect($owner);
        Http::fake(['*/me/player/currently-playing*' => Http::response('', 204)]);

        $this->actingAs($owner)->get(route('profile.show', $owner->username))->assertSee('Nada tocando no momento');
        // visitante: Spotify é privado por padrão → nada aparece
        $this->actingAs($visitor)->get(route('profile.show', $owner->username))->assertOk()->assertDontSee('Ouvindo agora');

        // conexão antiga (sem a permissão nova): pede reconexão, sem chamar a API
        $old = User::factory()->create();
        $this->connect($old, 'user-top-read user-read-recently-played');
        $this->actingAs($old)->get(route('profile.show', $old->username))->assertSee('Reconectar Spotify');
    }

    public function test_visitor_sees_now_playing_only_when_owner_made_spotify_public(): void
    {
        Http::fake(['*/me/player/currently-playing*' => Http::response(['is_playing' => true, 'item' => ['name' => 'Faixa Publica', 'artists' => [['name' => 'B']], 'album' => ['images' => []]]])]);
        $owner = User::factory()->create(['privacy' => ['spotify' => true]]);
        $visitor = User::factory()->create();
        $this->connect($owner);
        $this->actingAs($visitor)->get(route('profile.show', $owner->username))->assertSee('Faixa Publica');
    }

    public function test_global_stats_page_renders_with_a_connected_account(): void
    {
        $user = User::factory()->create();
        $this->connect($user);
        $this->actingAs($user)->get(route('stats.index'))->assertOk()->assertSee('Ver estatísticas do Spotify');
    }

    public function test_dedicated_spotify_page_requires_login_and_handles_both_states(): void
    {
        $this->get(route('spotify.index'))->assertRedirect(route('login'));

        $guest = User::factory()->create(); // sem conexão
        $this->actingAs($guest)->get(route('spotify.index'))->assertOk()->assertSee('Conta não conectada')
            ->assertSee(route('spotify.index'), false); // link na navbar

        Http::fake(['*/me/player/currently-playing*' => Http::response('', 204), '*' => Http::response(['items' => []])]);
        $user = User::factory()->create();
        $this->connect($user);
        $this->actingAs($user)->get(route('spotify.index', ['periodo' => 'week']))->assertOk()
            ->assertSee('Semanal')->assertSee('Nada tocando no momento')->assertSee('Sincronizar');
    }
}
