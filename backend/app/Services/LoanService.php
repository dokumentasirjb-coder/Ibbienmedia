<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoanService
{
    public const RELATIONS = ['item.category', 'items.item.category', 'user', 'approver'];

    public function create(User $user, array $data): Loan
    {
        return DB::transaction(function () use ($user, $data) {
            $normalizedItems = $this->normalizeItems($data);
            $sortedIds = array_keys($normalizedItems);
            sort($sortedIds);

            $lockedItems = Item::whereIn('id', $sortedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalQuantity = 0;
            $firstItemId = $sortedIds[0];

            foreach ($sortedIds as $itemId) {
                $qty = $normalizedItems[$itemId];
                $item = $lockedItems->get($itemId);

                if (! $item) {
                    throw ValidationException::withMessages([
                        'items' => ['Salah satu alat yang dipilih tidak ditemukan.'],
                    ]);
                }

                if (! $item->is_active) {
                    throw ValidationException::withMessages([
                        'items' => ["Alat \"{$item->name}\" sedang tidak aktif dan tidak dapat dipinjam."],
                    ]);
                }

                if ($item->condition === 'maintenance') {
                    throw ValidationException::withMessages([
                        'items' => ["Alat \"{$item->name}\" sedang dalam perawatan dan belum dapat dipinjam."],
                    ]);
                }

                if ($item->stock_available < $qty) {
                    $errorKey = isset($data['items']) ? 'items' : 'quantity';
                    throw ValidationException::withMessages([
                        $errorKey => ["Stok tersedia untuk \"{$item->name}\" tidak mencukupi. Tersisa {$item->stock_available} unit."],
                    ]);
                }

                $totalQuantity += $qty;
            }

            foreach ($sortedIds as $itemId) {
                $item = $lockedItems->get($itemId);
                $item->stock_available -= $normalizedItems[$itemId];
                $item->save();
            }

            $borrowerType = ($data['borrower_type'] ?? 'internal') === 'external' ? 'external' : 'internal';

            $loan = Loan::create([
                'loan_code' => $this->generateLoanCode(),
                'user_id' => $user->id,
                'item_id' => $firstItemId,
                'quantity' => $totalQuantity,
                'borrow_date' => $data['borrow_date'],
                'due_date' => $data['due_date'],
                'purpose' => $data['purpose'],
                'borrower_type' => $borrowerType,
                'institution_name' => $borrowerType === 'external' ? ($data['institution_name'] ?? null) : null,
                'letter_path' => $data['letter_path'] ?? null,
                'letter_original_name' => $data['letter_original_name'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'pending',
            ]);

            foreach ($sortedIds as $itemId) {
                LoanItem::create([
                    'loan_id' => $loan->id,
                    'item_id' => $itemId,
                    'quantity' => $normalizedItems[$itemId],
                ]);
            }

            return $loan->load(self::RELATIONS);
        });
    }

    public function cancel(Loan $loan, User $user): Loan
    {
        return DB::transaction(function () use ($loan, $user) {
            $lockedLoan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->user_id !== $user->id) {
                abort(403, 'Anda tidak berhak membatalkan peminjaman ini.');
            }

            if ($lockedLoan->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => ['Hanya pengajuan berstatus menunggu (pending) yang dapat dibatalkan.'],
                ]);
            }

            $lockedLoan->status = 'cancelled';
            $lockedLoan->save();

            $this->restoreStockForLoan($lockedLoan);

            return $lockedLoan->load(self::RELATIONS);
        });
    }

    public function approve(Loan $loan, User $admin, ?string $adminNotes = null): Loan
    {
        return DB::transaction(function () use ($loan, $admin, $adminNotes) {
            $lockedLoan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => ['Hanya pengajuan berstatus pending yang dapat disetujui.'],
                ]);
            }

            $lockedLoan->update([
                'status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now(),
                'admin_notes' => $adminNotes ?? $lockedLoan->admin_notes,
            ]);

            return $lockedLoan->load(self::RELATIONS);
        });
    }

    public function reject(Loan $loan, User $admin, string $adminNotes): Loan
    {
        return DB::transaction(function () use ($loan, $admin, $adminNotes) {
            $lockedLoan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => ['Hanya pengajuan berstatus pending yang dapat ditolak.'],
                ]);
            }

            $lockedLoan->update([
                'status' => 'rejected',
                'approved_by' => $admin->id,
                'approved_at' => now(),
                'admin_notes' => $adminNotes,
            ]);

            $this->restoreStockForLoan($lockedLoan);

            return $lockedLoan->load(self::RELATIONS);
        });
    }

    public function markBorrowed(Loan $loan, User $admin, ?string $adminNotes = null): Loan
    {
        return DB::transaction(function () use ($loan, $admin, $adminNotes) {
            $lockedLoan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->status !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => ['Hanya peminjaman yang sudah disetujui yang dapat ditandai diambil.'],
                ]);
            }

            $lockedLoan->update([
                'status' => 'borrowed',
                'approved_by' => $lockedLoan->approved_by ?? $admin->id,
                'approved_at' => $lockedLoan->approved_at ?? now(),
                'admin_notes' => $adminNotes ?? $lockedLoan->admin_notes,
            ]);

            return $lockedLoan->load(self::RELATIONS);
        });
    }

    public function markReturned(Loan $loan, User $admin, string $returnCondition, ?string $adminNotes = null): Loan
    {
        return DB::transaction(function () use ($loan, $admin, $returnCondition, $adminNotes) {
            $lockedLoan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedLoan->status, ['borrowed', 'approved'], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya peminjaman aktif (approved/borrowed) yang dapat ditandai dikembalikan.'],
                ]);
            }

            $lockedLoan->update([
                'status' => 'returned',
                'returned_at' => now(),
                'return_condition' => $returnCondition,
                'approved_by' => $lockedLoan->approved_by ?? $admin->id,
                'approved_at' => $lockedLoan->approved_at ?? now(),
                'admin_notes' => $adminNotes ?? $lockedLoan->admin_notes,
            ]);

            $this->restoreStockForLoan($lockedLoan);

            return $lockedLoan->load(self::RELATIONS);
        });
    }

    /**
     * Normalize multi-item or legacy single-item payload into [item_id => quantity].
     */
    private function normalizeItems(array $data): array
    {
        $merged = [];

        if (! empty($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $entry) {
                $itemId = (int) $entry['item_id'];
                $qty = (int) $entry['quantity'];
                if ($qty < 1) {
                    continue;
                }
                $merged[$itemId] = ($merged[$itemId] ?? 0) + $qty;
            }
        } elseif (! empty($data['item_id'])) {
            $merged[(int) $data['item_id']] = max(1, (int) ($data['quantity'] ?? 1));
        }

        if (empty($merged)) {
            throw ValidationException::withMessages([
                'items' => ['Pilih minimal satu alat untuk dipinjam.'],
            ]);
        }

        return $merged;
    }

    private function restoreStockForLoan(Loan $loan): void
    {
        $loanItems = $loan->items()->get();

        if ($loanItems->isEmpty()) {
            $item = Item::whereKey($loan->item_id)->lockForUpdate()->first();
            if ($item) {
                $item->stock_available = min($item->stock_total, $item->stock_available + $loan->quantity);
                $item->save();
            }

            return;
        }

        $grouped = [];
        foreach ($loanItems as $li) {
            $grouped[$li->item_id] = ($grouped[$li->item_id] ?? 0) + (int) $li->quantity;
        }

        $sortedIds = array_keys($grouped);
        sort($sortedIds);

        $items = Item::whereIn('id', $sortedIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($sortedIds as $itemId) {
            $item = $items->get($itemId);
            if ($item) {
                $item->stock_available = min($item->stock_total, $item->stock_available + $grouped[$itemId]);
                $item->save();
            }
        }
    }

    private function generateLoanCode(): string
    {
        $date = now()->format('Ymd');

        do {
            $code = 'LN-'.$date.'-'.Str::upper(Str::random(4));
        } while (Loan::where('loan_code', $code)->exists());

        return $code;
    }
}
