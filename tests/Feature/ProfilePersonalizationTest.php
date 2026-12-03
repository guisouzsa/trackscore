<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProfilePersonalizationTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private function payload(User $user, array $extra = []): array
    {
        return $extra + ['display_name' => $user->shownName(), 'username' => $user->username];
    }

    public function test_banner_upload_position_accent_location_and_links_are_saved_and_rendered(): void
    {
        $user = User::factory()->create();
        $res = $this->actingAs($user)->put(route('settings.update'), $this->payload($user, [
            'banner' => UploadedFile::fake()->createWithContent('capa.png', base64_decode(self::PNG)),
            'banner_position' => 20, 'accent' => 'rosa', 'location' => 'Belo Horizonte, Brasil',
            'links' => [['label' => 'Instagram', 'url' => 'https://instagram.com/exemplo']],
        ]));
        $res->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertStringStartsWith('/midia/banner/'.$user->id.'/', $user->banner_url);
        $this->get($user->banner_url)->assertOk();
        $this->assertSame(20, $user->banner_position);
        $this->assertSame('rosa', $user->accent);

        $page = $this->get(route('profile.show', $user->username))->assertOk();
        $page->assertSee($user->banner_url, false)->assertSee('background-position:center 20%', false)
            ->assertSee(User::ACCENTS['rosa'], false)->assertSee('Belo Horizonte, Brasil')->assertSee('Instagram');

        // remover o banner volta ao padrão
        $this->actingAs($user)->put(route('settings.update'), $this->payload($user, ['remove_banner' => 1]))->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->banner_url);
        $this->assertDatabaseMissing('user_images', ['user_id' => $user->id, 'kind' => 'banner']);
        $this->get($user->banner_url ?? '/midia/banner/'.$user->id.'/x')->assertNotFound();
    }

    public function test_invalid_banner_accent_and_links_are_rejected(): void
    {
        $user = User::factory()->create();
        $bad = fn (array $extra) => $this->actingAs($user)->put(route('settings.update'), $this->payload($user, $extra));

        $bad(['banner' => UploadedFile::fake()->create('x.php', 10, 'text/x-php')])->assertSessionHasErrors('banner');
        $bad(['banner' => UploadedFile::fake()->create('enorme.png', 5000, 'image/png')])->assertSessionHasErrors('banner');
        $bad(['accent' => 'vermelho-neon'])->assertSessionHasErrors('accent');
        $bad(['banner_position' => 250])->assertSessionHasErrors('banner_position');
        $bad(['links' => [['label' => 'x', 'url' => 'javascript:alert(1)']]])->assertSessionHasErrors('links.0.url');
    }

    public function test_settings_page_exposes_banner_editor_and_username_check(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('settings.edit'))->assertOk()
            ->assertSee('name="banner"', false)->assertSee('name="accent"', false)->assertSee('data-username-check', false)
            ->assertSee('/@'.$user->username);
    }
}
