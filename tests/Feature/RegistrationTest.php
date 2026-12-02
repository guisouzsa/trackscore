<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_can_register_and_return_to_login(): void
    {
        $response = $this->post('/cadastro', [
            'name' => 'Usuário Teste',
            'email' => 'cadastro@trackscore.test',
            'password' => 'TrackScore123',
        ]);

        $response->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => 'cadastro@trackscore.test']);
    }
}
