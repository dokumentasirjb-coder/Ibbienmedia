<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_categories_items_users_and_view_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);

        Sanctum::actingAs($admin);

        // Category CRUD
        $catId = $this->postJson('/api/admin/categories', [
            'name' => 'Lighting',
            'description' => 'Lampu studio',
            'icon' => 'Lightbulb',
        ])->assertCreated()->json('data.id');

        $this->putJson("/api/admin/categories/{$catId}", [
            'name' => 'Lighting Studio',
            'description' => 'Lampu dan softbox',
            'icon' => 'Lightbulb',
        ])->assertOk()->assertJsonPath('data.name', 'Lighting Studio');

        // Item CRUD
        $itemId = $this->postJson('/api/admin/items', [
            'category_id' => $catId,
            'code' => 'LGT-001',
            'name' => 'Amaran 200d S',
            'brand' => 'Aputure',
            'stock_total' => 2,
            'condition' => 'good',
            'location' => 'Rak D1',
        ])->assertCreated()->json('data.id');

        // Active loan prevents item deletion
        Loan::create([
            'loan_code' => 'LN-TEST-0001',
            'user_id' => $member->id,
            'item_id' => $itemId,
            'quantity' => 1,
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'purpose' => 'Test lock delete',
            'status' => 'pending',
        ]);

        Item::find($itemId)->update(['stock_available' => 1]);

        $this->deleteJson("/api/admin/items/{$itemId}")->assertUnprocessable();
        $this->deleteJson("/api/admin/categories/{$catId}")->assertUnprocessable();

        // Update item stock total adjusts available safely
        $this->putJson("/api/admin/items/{$itemId}", [
            'category_id' => $catId,
            'code' => 'LGT-001',
            'name' => 'Amaran 200d S Updated',
            'brand' => 'Aputure',
            'stock_total' => 4,
            'condition' => 'good',
            'location' => 'Rak D1',
            'is_active' => true,
        ])->assertOk()
            ->assertJsonPath('data.stock_available', 3);

        // Admin cannot demote self
        $this->patchJson("/api/admin/users/{$admin->id}", [
            'role' => 'member',
        ])->assertUnprocessable();

        // Admin can update member role & status
        $this->patchJson("/api/admin/users/{$member->id}", [
            'role' => 'admin',
            'department' => 'Koordinator',
        ])->assertOk()->assertJsonPath('data.role', 'admin');

        // Dashboard returns expected keys
        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure(['stats', 'recent_loans', 'category_breakdown'])
            ->assertJsonPath('stats.total_items', 1)
            ->assertJsonPath('stats.pending_loans', 1);
    }
}
