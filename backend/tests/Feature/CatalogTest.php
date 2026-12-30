<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_list_categories_and_filter_items(): void
    {
        $camCat = Category::create(['name' => 'Kamera', 'slug' => 'kamera', 'icon' => 'Camera']);
        $micCat = Category::create(['name' => 'Audio', 'slug' => 'audio', 'icon' => 'Mic']);

        $activeCam = Item::create([
            'category_id' => $camCat->id,
            'code' => 'CAM-001',
            'name' => 'Sony A7 IV',
            'slug' => 'sony-a7-iv',
            'brand' => 'Sony',
            'stock_total' => 2,
            'stock_available' => 2,
            'condition' => 'good',
            'is_active' => true,
        ]);

        Item::create([
            'category_id' => $micCat->id,
            'code' => 'MIC-001',
            'name' => 'DJI Mic 2',
            'slug' => 'dji-mic-2',
            'brand' => 'DJI',
            'stock_total' => 1,
            'stock_available' => 0,
            'condition' => 'good',
            'is_active' => true,
        ]);

        Item::create([
            'category_id' => $camCat->id,
            'code' => 'CAM-OFF',
            'name' => 'Inactive Cam',
            'slug' => 'inactive-cam',
            'stock_total' => 1,
            'stock_available' => 1,
            'condition' => 'good',
            'is_active' => false,
        ]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/items')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/items?available_only=1&category_id=' . $camCat->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeCam->id);

        $this->getJson('/api/items/' . $activeCam->id)
            ->assertOk()
            ->assertJsonPath('data.code', 'CAM-001');
    }
}
