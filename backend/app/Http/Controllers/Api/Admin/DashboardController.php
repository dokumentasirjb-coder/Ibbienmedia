<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $today = now()->toDateString();

        $stats = [
            'total_items' => Item::count(),
            'total_units' => (int) Item::sum('stock_total'),
            'available_units' => (int) Item::sum('stock_available'),
            'total_users' => User::count(),
            'pending_loans' => Loan::where('status', 'pending')->count(),
            'approved_loans' => Loan::where('status', 'approved')->count(),
            'borrowed_loans' => Loan::where('status', 'borrowed')->count(),
            'overdue_loans' => Loan::where('status', 'borrowed')
                ->whereDate('due_date', '<', $today)
                ->count(),
            'returned_loans' => Loan::where('status', 'returned')->count(),
        ];

        $recentLoans = Loan::query()
            ->with(LoanService::RELATIONS)
            ->latest()
            ->take(8)
            ->get();

        $categoryBreakdown = Category::query()
            ->withCount('items')
            ->withSum('items as total_units', 'stock_total')
            ->withSum('items as available_units', 'stock_available')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'icon' => $category->icon,
                'items_count' => $category->items_count,
                'total_units' => (int) ($category->total_units ?? 0),
                'available_units' => (int) ($category->available_units ?? 0),
            ]);

        return response()->json([
            'stats' => $stats,
            'recent_loans' => $recentLoans,
            'category_breakdown' => $categoryBreakdown,
        ]);
    }
}
