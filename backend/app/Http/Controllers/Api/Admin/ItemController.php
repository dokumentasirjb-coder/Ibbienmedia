<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\LoanItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Item::query()->with('category')->latest();

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'code' => ['nullable', 'string', 'max:50', 'unique:items,code'],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'specifications' => ['nullable'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'max:3072'],
            'stock_total' => ['required', 'integer', 'min:1'],
            'condition' => ['nullable', 'string', 'in:good,fair,maintenance'],
            'location' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $specifications = $this->parseSpecifications($validated['specifications'] ?? null);
        $imageUrl = $validated['image_url'] ?? null;

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('items', 'public');
            $imageUrl = '/storage/'.ltrim($path, '/');
        }

        $item = Item::create([
            'category_id' => $validated['category_id'],
            'code' => $validated['code'] ? Str::upper($validated['code']) : $this->generateCode($validated['name']),
            'name' => $validated['name'],
            'slug' => $this->generateUniqueSlug($validated['name']),
            'brand' => $validated['brand'] ?? null,
            'description' => $validated['description'] ?? null,
            'specifications' => $specifications,
            'image_url' => $imageUrl,
            'stock_total' => (int) $validated['stock_total'],
            'stock_available' => (int) $validated['stock_total'],
            'condition' => $validated['condition'] ?? 'good',
            'location' => $validated['location'] ?? null,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        return response()->json([
            'message' => 'Alat berhasil ditambahkan.',
            'data' => $item->load('category'),
        ], 201);
    }

    public function update(Request $request, Item $item): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('items', 'code')->ignore($item->id)],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'specifications' => ['nullable'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'max:3072'],
            'stock_total' => ['required', 'integer', 'min:1'],
            'condition' => ['required', 'string', 'in:good,fair,maintenance'],
            'location' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newStockTotal = (int) $validated['stock_total'];
        $reservedUnits = max(0, $item->stock_total - $item->stock_available);
        if ($newStockTotal < $reservedUnits) {
            return response()->json([
                'message' => "Total stok tidak boleh kurang dari jumlah unit yang sedang dipinjam/dipesan ({$reservedUnits} unit).",
                'errors' => [
                    'stock_total' => ["Minimal total stok adalah {$reservedUnits} unit."],
                ],
            ], 422);
        }

        $imageUrl = $item->image_url;
        if (array_key_exists('image_url', $validated)) {
            $imageUrl = $validated['image_url'];
        }
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('items', 'public');
            $imageUrl = '/storage/'.ltrim($path, '/');
        }

        $item->update([
            'category_id' => $validated['category_id'],
            'code' => Str::upper($validated['code']),
            'name' => $validated['name'],
            'slug' => $validated['name'] !== $item->name ? $this->generateUniqueSlug($validated['name'], $item->id) : $item->slug,
            'brand' => $validated['brand'] ?? null,
            'description' => $validated['description'] ?? null,
            'specifications' => array_key_exists('specifications', $validated)
                ? $this->parseSpecifications($validated['specifications'])
                : $item->specifications,
            'image_url' => $imageUrl,
            'stock_total' => $newStockTotal,
            'stock_available' => $newStockTotal - $reservedUnits,
            'condition' => $validated['condition'],
            'location' => $validated['location'] ?? null,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $item->is_active,
        ]);

        return response()->json([
            'message' => 'Data alat berhasil diperbarui.',
            'data' => $item->load('category'),
        ]);
    }

    public function destroy(Item $item): JsonResponse
    {
        $hasActiveLoans = $item->loans()
            ->whereIn('status', ['pending', 'approved', 'borrowed'])
            ->exists();

        $hasActiveLoanItems = LoanItem::where('item_id', $item->id)
            ->whereHas('loan', fn ($q) => $q->whereIn('status', ['pending', 'approved', 'borrowed']))
            ->exists();

        if ($hasActiveLoans || $hasActiveLoanItems) {
            return response()->json([
                'message' => 'Alat tidak dapat dihapus karena masih memiliki pengajuan atau peminjaman aktif.',
            ], 422);
        }

        $item->delete();

        return response()->json([
            'message' => 'Alat berhasil dihapus.',
        ]);
    }

    private function parseSpecifications(mixed $raw): ?array
    {
        if (is_null($raw) || $raw === '') {
            return null;
        }

        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'alat-media';
        $slug = $base;
        $counter = 2;

        while (Item::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function generateCode(string $name): string
    {
        $prefix = Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', $name) ?: 'ITM', 0, 3));

        do {
            $code = 'IBM-' . $prefix . '-' . Str::padLeft((string) random_int(1, 999), 3, '0');
        } while (Item::where('code', $code)->exists());

        return $code;
    }
}
