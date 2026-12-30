<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_code',
        'user_id',
        'item_id',
        'quantity',
        'borrow_date',
        'due_date',
        'returned_at',
        'purpose',
        'borrower_type',
        'institution_name',
        'letter_path',
        'letter_original_name',
        'notes',
        'status',
        'approved_by',
        'approved_at',
        'admin_notes',
        'return_condition',
    ];

    protected $appends = [
        'letter_url',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'borrow_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'returned_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function getLetterUrlAttribute(): ?string
    {
        if (! $this->letter_path) {
            return null;
        }

        return '/storage/'.ltrim($this->letter_path, '/');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
