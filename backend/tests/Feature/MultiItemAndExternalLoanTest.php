<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MultiItemAndExternalLoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_item_loan_decrements_and_restores_all_stocks(): void
    {
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $cat = Category::create(['name' => 'Produksi', 'slug' => 'produksi', 'icon' => 'Camera']);
        $itemA = Item::create([
            'category_id' => $cat->id,
            'code' => 'PRD-001',
            'name' => 'Kamera A',
            'slug' => 'kamera-a',
            'stock_total' => 3,
            'stock_available' => 3,
            'condition' => 'good',
            'is_active' => true,
        ]);
        $itemB = Item::create([
            'category_id' => $cat->id,
            'code' => 'PRD-002',
            'name' => 'Mic B',
            'slug' => 'mic-b',
            'stock_total' => 2,
            'stock_available' => 2,
            'condition' => 'good',
            'is_active' => true,
        ]);

        Sanctum::actingAs($member);

        $res = $this->postJson('/api/loans', [
            'items' => [
                ['item_id' => $itemA->id, 'quantity' => 2],
                ['item_id' => $itemB->id, 'quantity' => 1],
            ],
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'purpose' => 'Liputan gabungan',
            'borrower_type' => 'internal',
        ])->assertCreated()
            ->assertJsonPath('data.quantity', 3)
            ->assertJsonCount(2, 'data.items');

        $loanId = $res->json('data.id');
        $this->assertEquals(1, $itemA->fresh()->stock_available);
        $this->assertEquals(1, $itemB->fresh()->stock_available);

        Sanctum::actingAs($admin);
        $this->postJson("/api/admin/loans/{$loanId}/approve")->assertOk();
        $this->postJson("/api/admin/loans/{$loanId}/borrow")->assertOk();
        $this->postJson("/api/admin/loans/{$loanId}/return", [
            'return_condition' => 'good',
        ])->assertOk();

        $this->assertEquals(3, $itemA->fresh()->stock_available);
        $this->assertEquals(2, $itemB->fresh()->stock_available);
    }

    public function test_external_loan_requires_institution_and_letter_upload(): void
    {
        Storage::fake('public');

        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $cat = Category::create(['name' => 'Audio', 'slug' => 'audio', 'icon' => 'Mic']);
        $item = Item::create([
            'category_id' => $cat->id,
            'code' => 'AUD-001',
            'name' => 'DJI Mic',
            'slug' => 'dji-mic',
            'stock_total' => 2,
            'stock_available' => 2,
            'condition' => 'good',
            'is_active' => true,
        ]);

        Sanctum::actingAs($member);

        // Missing institution_name & letter -> 422
        $this->postJson('/api/loans', [
            'items' => [['item_id' => $item->id, 'quantity' => 1]],
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDay()->toDateString(),
            'purpose' => 'Acara luar',
            'borrower_type' => 'external',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['institution_name', 'letter']);

        // Valid multipart upload with PDF letter -> 201
        $letter = UploadedFile::fake()->create('surat-pinjam.pdf', 120, 'application/pdf');
        $res = $this->post('/api/loans', [
            'items' => json_encode([['item_id' => $item->id, 'quantity' => 1]]),
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDay()->toDateString(),
            'purpose' => 'Kerjasama seminar',
            'borrower_type' => 'external',
            'institution_name' => 'BEM Fakultas Teknik',
            'letter' => $letter,
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.borrower_type', 'external')
            ->assertJsonPath('data.institution_name', 'BEM Fakultas Teknik')
            ->assertJsonPath('data.letter_original_name', 'surat-pinjam.pdf');

        $letterUrl = $res->json('data.letter_url');
        $this->assertStringStartsWith('/storage/loan-letters/', $letterUrl);
        Storage::disk('public')->assertExists($res->json('data.letter_path'));
    }
}
