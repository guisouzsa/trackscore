<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserImagesTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    public function test_stored_image_is_served_with_cache_headers_and_exact_bytes(): void
    {
        $user = User::factory()->create();
        $url = UserImage::store($user->id, 'avatar', base64_decode(self::PNG), 'image/png');
        $res = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame(base64_decode(self::PNG), $res->getContent());
        $this->assertStringContainsString('immutable', $res->headers->get('Cache-Control'));
        // versão antiga na URL ainda serve a imagem atual, só sem cache longo
        $this->assertStringNotContainsString('immutable', $this->get('/midia/avatar/'.$user->id.'/antiga')->assertOk()->headers->get('Cache-Control'));
    }

    public function test_unknown_kind_or_missing_image_is_404_and_replace_keeps_one_row(): void
    {
        $user = User::factory()->create();
        $this->get('/midia/avatar/'.$user->id.'/x')->assertNotFound();
        $this->get('/midia/outro/'.$user->id.'/x')->assertNotFound();
        UserImage::store($user->id, 'banner', 'abc', 'image/png');
        UserImage::store($user->id, 'banner', 'abcd', 'image/png');
        $this->assertSame(1, UserImage::where('user_id', $user->id)->count());
    }

    public function test_avatar_appears_on_profile_page_and_import_command_moves_legacy_files(): void
    {
        $user = User::factory()->create();
        $dir = public_path('uploads/avatars'); @mkdir($dir, 0777, true);
        $file = $dir.'/teste-legado-'.$user->id.'.png'; file_put_contents($file, base64_decode(self::PNG));
        $user->update(['avatar_url' => '/uploads/avatars/'.basename($file), 'banner_url' => '/uploads/banners/nao-existe.jpg']);

        $this->artisan('trackscore:import-uploads')->assertSuccessful();
        $user->refresh();
        $this->assertStringStartsWith('/midia/avatar/'.$user->id.'/', $user->avatar_url);
        $this->assertSame('/uploads/banners/nao-existe.jpg', $user->banner_url);   // sem arquivo: fica como está
        $this->get(route('profile.show', $user->username))->assertOk()->assertSee($user->avatar_url, false);
        $this->get($user->avatar_url)->assertOk();
        @unlink($file);
    }
}
