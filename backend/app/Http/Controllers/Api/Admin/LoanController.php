<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    public function __construct(private readonly LoanService $loanService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Loan::query()
            ->with(LoanService::RELATIONS)
            ->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($borrowerType = $request->query('borrower_type')) {
            $query->where('borrower_type', $borrowerType);
        }

        if ($request->boolean('overdue')) {
            $query->where('status', 'borrowed')
                ->whereDate('due_date', '<', now()->toDateString());
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('loan_code', 'like', "%{$search}%")
                    ->orWhere('purpose', 'like', "%{$search}%")
                    ->orWhere('institution_name', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('item', fn ($i) => $i->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                    ->orWhereHas('items.item', fn ($i) => $i->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json($query->paginate($perPage));
    }

    public function approve(Request $request, Loan $loan): JsonResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->loanService->approve($loan, $request->user(), $validated['admin_notes'] ?? null);

        return response()->json([
            'message' => 'Pengajuan peminjaman berhasil disetujui.',
            'data' => $updated,
        ]);
    }

    public function reject(Request $request, Loan $loan): JsonResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:1000'],
        ]);

        $updated = $this->loanService->reject($loan, $request->user(), $validated['admin_notes']);

        return response()->json([
            'message' => 'Pengajuan peminjaman berhasil ditolak.',
            'data' => $updated,
        ]);
    }

    public function borrow(Request $request, Loan $loan): JsonResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->loanService->markBorrowed($loan, $request->user(), $validated['admin_notes'] ?? null);

        return response()->json([
            'message' => 'Status peminjaman diperbarui menjadi sedang dipinjam.',
            'data' => $updated,
        ]);
    }

    public function returnLoan(Request $request, Loan $loan): JsonResponse
    {
        $validated = $request->validate([
            'return_condition' => ['required', 'string', 'in:good,fair,damaged'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->loanService->markReturned(
            $loan,
            $request->user(),
            $validated['return_condition'],
            $validated['admin_notes'] ?? null,
        );

        return response()->json([
            'message' => 'Alat berhasil ditandai dikembalikan dan stok diperbarui.',
            'data' => $updated,
        ]);
    }
}
