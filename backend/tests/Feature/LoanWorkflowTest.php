<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createItem(int $stock = 2): Item
    {
        $category = Category::create([
            'name' => 'Kamera',
            'slug' => 'kamera-' . uniqid(),
            'icon' => 'Camera',
        ]);

        return Item::create([
            'category_id' => $category->id,
            'code' => 'CAM-' . rand(100, 999),
            'name' => 'Sony A7 IV',
            'slug' => 'sony-a7-iv-' . uniqid(),
            'stock_total' => $stock,
            'stock_available' => $stock,
            'condition' => 'good',
            'is_active' => true,
        ]);
    }

    public function test_member_loan_lifecycle_and_stock_updates(): void
    {
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $item = $this->createItem(2);

        Sanctum::actingAs($member);

        // Non-admin blocked from admin routes
        $this->getJson('/api/admin/dashboard')->assertForbidden();

        // Over-stock request fails
        $this->postJson('/api/loans', [
            'item_id' => $item->id,
            'quantity' => 5,
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'purpose' => 'Test over stock',
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');

        // Create valid loan decrements stock
        $createRes = $this->postJson('/api/loans', [
            'item_id' => $item->id,
            'quantity' => 1,
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'purpose' => 'Liputan acara',
        ])->assertCreated();

        $loanId = $createRes->json('data.id');
        $this->assertEquals(1, $item->fresh()->stock_available);

        // Admin approves -> marks borrowed -> marks returned (restores stock)
        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/loans/{$loanId}/approve", [
            'admin_notes' => 'Disetujui',
        ])->assertOk()->assertJsonPath('data.status', 'approved');

        $this->postJson("/api/admin/loans/{$loanId}/borrow")
            ->assertOk()->assertJsonPath('data.status', 'borrowed');

        $this->postJson("/api/admin/loans/{$loanId}/return", [
            'return_condition' => 'good',
            'admin_notes' => 'Kembali lengkap',
        ])->assertOk()->assertJsonPath('data.status', 'returned');

        $this->assertEquals(2, $item->fresh()->stock_available);
    }

    public function test_cancel_and_reject_restore_stock(): void
    {
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $item = $this->createItem(2);

        Sanctum::actingAs($member);
        $loan1 = $this->postJson('/api/loans', [
            'item_id' => $item->id,
            'quantity' => 1,
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDay()->toDateString(),
            'purpose' => 'Cancel test',
        ])->assertCreated()->json('data.id');

        $this->assertEquals(1, $item->fresh()->stock_available);

        $this->postJson("/api/loans/{$loan1}/cancel")
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertEquals(2, $item->fresh()->stock_available);

        $loan2 = $this->postJson('/api/loans', [
            'item_id' => $item->id,
            'quantity' => 2,
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDay()->toDateString(),
            'purpose' => 'Reject test',
        ])->assertCreated()->json('data.id');

        $this->assertEquals(0, $item->fresh()->stock_available);

        Sanctum::actingAs($admin);
        $this->postJson("/api/admin/loans/{$loan2}/reject", [
            'admin_notes' => 'Alat dipakai kegiatan internal.',
        ])->assertOk()->assertJsonPath('data.status', 'rejected');

        $this->assertEquals(2, $item->fresh()->stock_available);
    }
}
