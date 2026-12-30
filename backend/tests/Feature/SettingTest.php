<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_fetch_branding_and_admin_can_update_logo_and_favicon(): void
    {
        Storage::fake('public');

        $this->getJson('/api/settings/public')
            ->assertOk()
            ->assertJsonStructure(['data' => ['site_name', 'site_tagline', 'logo_url', 'favicon_url', 'google_login_enabled']]);

        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        Sanctum::actingAs($member);
        $this->postJson('/api/admin/settings', ['site_name' => 'Hack'])->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        Sanctum::actingAs($admin);

        $logo = UploadedFile::fake()->image('logo.png', 200, 200);
        $favicon = UploadedFile::fake()->image('favicon.png', 64, 64);

        $res = $this->post('/api/admin/settings', [
            'site_name' => 'Studio Ibbien',
            'site_tagline' => 'Portal Pinjam Alat',
            'logo' => $logo,
            'favicon' => $favicon,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.site_name', 'Studio Ibbien')
            ->assertJsonPath('data.site_tagline', 'Portal Pinjam Alat');

        $this->assertStringStartsWith('/storage/branding/', $res->json('data.logo_url'));
        $this->assertStringStartsWith('/storage/branding/', $res->json('data.favicon_url'));
    }
}
