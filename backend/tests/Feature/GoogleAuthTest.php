<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_gracefully_handles_missing_credentials(): void
    {
        config()->set('services.google.client_id', '');
        config()->set('services.google.client_secret', '');

        $this->get('/api/auth/google/redirect')
            ->assertRedirect()
            ->assertRedirectContains('/login?error=google_not_configured');
    }

    public function test_google_callback_creates_member_user(): void
    {
        $fakeGoogleUser = Mockery::mock(SocialiteUser::class);
        $fakeGoogleUser->shouldReceive('getId')->andReturn('google-12345');
        $fakeGoogleUser->shouldReceive('getEmail')->andReturn('newgoogle@ibbienmedia.local');
        $fakeGoogleUser->shouldReceive('getName')->andReturn('Pengguna Google');
        $fakeGoogleUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.png');

        $provider = Mockery::mock();
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($fakeGoogleUser);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get('/api/auth/google/callback')
            ->assertRedirect()
            ->assertRedirectContains('/auth/google/callback?token=');

        $this->assertDatabaseHas('users', [
            'email' => 'newgoogle@ibbienmedia.local',
            'google_id' => 'google-12345',
            'role' => 'member',
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_google_callback_links_existing_user(): void
    {
        $existing = User::factory()->create([
            'email' => 'existing@ibbienmedia.local',
            'google_id' => null,
            'is_active' => true,
        ]);

        $fakeExisting = Mockery::mock(SocialiteUser::class);
        $fakeExisting->shouldReceive('getId')->andReturn('google-99999');
        $fakeExisting->shouldReceive('getEmail')->andReturn($existing->email);
        $fakeExisting->shouldReceive('getName')->andReturn($existing->name);
        $fakeExisting->shouldReceive('getAvatar')->andReturn('https://example.com/existing.png');

        $provider = Mockery::mock();
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($fakeExisting);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get('/api/auth/google/callback')
            ->assertRedirect()
            ->assertRedirectContains('/auth/google/callback?token=');

        $this->assertEquals('google-99999', $existing->fresh()->google_id);
    }
}
