<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_logout_and_wrong_credentials(): void
    {
        $user = User::factory()->create(['email' => 'a@b.com', 'password' => Hash::make('segredo123')]);

        $this->post('/login', ['email' => 'a@b.com', 'password' => 'errada'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'a@b.com', 'password' => 'segredo123'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'a@b.com']);
        $codes = [];
        for ($i = 0; $i < 8; $i++) $codes[] = $this->post('/login', ['email' => 'a@b.com', 'password' => 'x'])->getStatusCode();
        $this->assertContains(429, $codes);
    }

    public function test_password_reset_flow_does_not_reveal_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'a@b.com']);

        $r1 = $this->post('/esqueci-senha', ['email' => 'a@b.com']);
        $r2 = $this->post('/esqueci-senha', ['email' => 'ninguem@b.com']);
        $this->assertSame(session('status'), $r2->getSession()->get('status'));
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use ($user) {
            $this->post('/redefinir-senha', ['token' => $n->token, 'email' => $user->email, 'password' => 'novasenha1', 'password_confirmation' => 'novasenha1'])->assertRedirect(route('login'));
            return true;
        });
        $this->assertTrue(Hash::check('novasenha1', $user->fresh()->password));
        Notification::assertCount(1);
        $this->post('/redefinir-senha', ['token' => 'invalido', 'email' => $user->email, 'password' => 'outrasenha1', 'password_confirmation' => 'outrasenha1'])->assertSessionHasErrors('email');
    }

    public function test_settings_update_validates_username_and_uploads_avatar(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create(['username' => 'ocupado']);

        $base = ['display_name' => 'Novo Nome', 'username' => 'novo_user', 'bio' => 'Oi'];
        $this->actingAs($user)->put(route('settings.update'), $base)->assertRedirect();
        $this->assertSame('novo_user', $user->fresh()->username);
        $this->actingAs($user)->put(route('settings.update'), ['username' => 'ocupado'] + $base)->assertSessionHasErrors('username');
        $this->actingAs($user)->put(route('settings.update'), ['username' => 'Com Espaço'] + $base)->assertSessionHasErrors('username');

        $this->actingAs($user)->put(route('settings.update'), $base + ['avatar' => UploadedFile::fake()->create('x.php', 10, 'text/x-php')])->assertSessionHasErrors('avatar');
        $this->actingAs($user)->put(route('settings.update'), $base + ['avatar' => UploadedFile::fake()->create('grande.png', 3000, 'image/png')])->assertSessionHasErrors('avatar');
        $this->actingAs($user)->put(route('settings.update'), $base + ['avatar' => UploadedFile::fake()->createWithContent('ok.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='))])->assertSessionHasNoErrors();
        $path = $user->fresh()->avatar_url;
        $this->assertStringStartsWith('/midia/avatar/'.$user->id.'/', $path);
        $this->get($path)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertDatabaseHas('user_images', ['user_id' => $user->id, 'kind' => 'avatar']);
        $this->assertDirectoryDoesNotExist(public_path('uploads/avatars/'.basename($path)));
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('antiga123')]);
        $this->actingAs($user)->put(route('settings.password'), ['current_password' => 'errada', 'password' => 'nova12345', 'password_confirmation' => 'nova12345'])->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put(route('settings.password'), ['current_password' => 'antiga123', 'password' => 'nova12345', 'password_confirmation' => 'nova12345'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nova12345', $user->fresh()->password));
    }

    public function test_private_profile_is_locked_for_strangers_but_open_to_followers(): void
    {
        [$owner, $follower, $stranger] = User::factory()->count(3)->create();
        $owner->update(['is_private' => true]);
        $follower->following()->attach($owner->id);
        $album = $this->makeAlbum('Álbum Secreto', 'Banda');
        Review::create(['user_id' => $owner->id, 'album_id' => $album->id, 'rating' => 4, 'body' => 'Texto privado']);

        $this->get(route('profile.show', $owner->username))->assertOk()->assertDontSee('Texto privado')->assertDontSee('Álbum Secreto');
        $this->actingAs($stranger)->get(route('profile.show', $owner->username))->assertOk()->assertDontSee('Álbum Secreto');
        $this->actingAs($follower)->get(route('profile.show', $owner->username))->assertOk()->assertSee('Álbum Secreto');
        $this->actingAs($owner)->get(route('profile.show', $owner->username))->assertOk()->assertSee('Álbum Secreto');
    }

    public function test_section_privacy_hides_only_that_section(): void
    {
        $owner = User::factory()->create(['privacy' => ['reviews' => false] + User::PRIVACY_DEFAULTS]);
        $album = $this->makeAlbum('Álbum Oculto', 'Banda');
        Review::create(['user_id' => $owner->id, 'album_id' => $album->id, 'rating' => 4]);
        $owner->favoriteAlbums()->attach($album->id);

        $this->get(route('profile.show', $owner->username))->assertOk()->assertViewHas('recent', fn ($r) => $r->isEmpty())
            ->assertViewHas('favoriteAlbums', fn ($f) => $f->count() === 1);
        $this->actingAs($owner)->get(route('profile.show', $owner->username))->assertViewHas('recent', fn ($r) => $r->count() === 1);

        $owner->update(['privacy' => ['follows' => false] + User::PRIVACY_DEFAULTS]);
        $this->app['auth']->forgetGuards();
        $this->get(route('profile.connections', [$owner->username, 'seguidores']))->assertForbidden();
        $this->get(route('profile.connections', [$owner->username, 'invalido']))->assertNotFound();
    }

    public function test_unknown_profile_is_404_and_me_redirects(): void
    {
        $this->get('/@nao-existe')->assertNotFound();
        $this->get('/u/nao-existe')->assertStatus(301)->assertRedirect('/@nao-existe'); // URL antiga redireciona
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('profile'))->assertRedirect(route('profile.show', $user->username));
    }
}
