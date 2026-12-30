<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Siti Aminah',
            'email' => 'siti@ibbienmedia.local',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'phone' => '08123456789',
            'department' => 'Fotografi',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['message', 'user', 'token'])
            ->assertJsonPath('user.role', 'member');

        $this->assertDatabaseHas('users', [
            'email' => 'siti@ibbienmedia.local',
            'role' => 'member',
        ]);
    }

    public function test_user_can_login_view_me_update_profile_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'member@test.local',
            'password' => 'password123',
            'role' => 'member',
            'is_active' => true,
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'member@test.local',
            'password' => 'password123',
        ]);

        $login->assertOk()->assertJsonStructure(['user', 'token']);
        $token = $login->json('token');

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', $user->email);

        $this->withToken($token)->putJson('/api/auth/profile', [
            'name' => 'Updated Member',
            'phone' => '0899999999',
            'department' => 'Audio',
        ])->assertOk()
            ->assertJsonPath('user.name', 'Updated Member')
            ->assertJsonPath('user.department', 'Audio');

        $this->withToken($token)->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_wrong_password_and_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@test.local',
            'password' => 'password123',
            'is_active' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'inactive@test.local',
            'password' => 'wrongpass',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/auth/login', [
            'email' => 'inactive@test.local',
            'password' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }
}
