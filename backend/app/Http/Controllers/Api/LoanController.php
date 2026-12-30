<?php

namespace App\Http\Controllers\Api;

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
        $query = $request->user()
            ->loans()
            ->with(LoanService::RELATIONS)
            ->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        if (is_string($request->input('items'))) {
            $decoded = json_decode($request->input('items'), true);
            $request->merge(['items' => is_array($decoded) ? $decoded : null]);
        }

        $validated = $request->validate([
            'items' => ['required_without:item_id', 'nullable', 'array', 'min:1'],
            'items.*.item_id' => ['required_with:items', 'integer', 'exists:items,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'item_id' => ['required_without:items', 'nullable', 'integer', 'exists:items,id'],
            'quantity' => ['required_with:item_id', 'nullable', 'integer', 'min:1'],
            'borrow_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:borrow_date'],
            'purpose' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'borrower_type' => ['nullable', 'string', 'in:internal,external'],
            'institution_name' => ['required_if:borrower_type,external', 'nullable', 'string', 'max:255'],
            'letter' => ['required_if:borrower_type,external', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'institution_name.required_if' => 'Nama lembaga / instansi wajib diisi untuk peminjaman antar lembaga.',
            'letter.required_if' => 'Surat permohonan peminjaman (PDF/JPG/PNG) wajib diunggah untuk lembaga luar.',
            'letter.mimes' => 'Format surat pinjam harus PDF, JPG, JPEG, atau PNG.',
            'letter.max' => 'Ukuran file surat pinjam maksimal 5 MB.',
        ]);

        if ($request->hasFile('letter')) {
            $file = $request->file('letter');
            $validated['letter_path'] = $file->store('loan-letters', 'public');
            $validated['letter_original_name'] = $file->getClientOriginalName();
        }

        $loan = $this->loanService->create($request->user(), $validated);

        return response()->json([
            'message' => 'Pengajuan peminjaman berhasil dibuat.',
            'data' => $loan,
        ], 201);
    }

    public function show(Request $request, Loan $loan): JsonResponse
    {
        $user = $request->user();
        if ($loan->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'Anda tidak memiliki akses ke peminjaman ini.');
        }

        return response()->json([
            'data' => $loan->load(LoanService::RELATIONS),
        ]);
    }

    public function cancel(Request $request, Loan $loan): JsonResponse
    {
        $updated = $this->loanService->cancel($loan, $request->user());

        return response()->json([
            'message' => 'Pengajuan peminjaman berhasil dibatalkan.',
            'data' => $updated,
        ]);
    }
}
