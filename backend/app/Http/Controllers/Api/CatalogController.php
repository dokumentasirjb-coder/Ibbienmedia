<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->withCount(['items' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $categories,
        ]);
    }

    public function items(Request $request): JsonResponse
    {
        $query = Item::query()->with('category');

        $includeInactive = $request->boolean('include_inactive') && $request->user()?->isAdmin();
        if (! $includeInactive) {
            $query->where('is_active', true);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($request->boolean('available_only')) {
            $query->where('stock_available', '>', 0)
                ->where('condition', '!=', 'maintenance');
        }

        if ($condition = $request->query('condition')) {
            $query->where('condition', $condition);
        }

        $perPage = min(max((int) $request->query('per_page', 12), 1), 100);

        $items = $query->orderBy('name')->paginate($perPage);

        return response()->json($items);
    }

    public function showItem(Request $request, Item $item): JsonResponse
    {
        if (! $item->is_active && ! $request->user()?->isAdmin()) {
            abort(404, 'Alat tidak ditemukan.');
        }

        return response()->json([
            'data' => $item->load('category'),
        ]);
    }
}
