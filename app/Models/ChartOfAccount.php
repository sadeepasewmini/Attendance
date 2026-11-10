<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChartOfAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'type',
        'parent_id',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class, 'account_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class, 'account_id');
    }

    public function getBalanceAttribute(): float
    {
        $debits = (float) $this->journalLines()->where('type', 'debit')->sum('amount');
        $credits = (float) $this->journalLines()->where('type', 'credit')->sum('amount');

        // Asset & Expense normal balance = Debit - Credit
        if (in_array($this->type, ['asset', 'expense', 'cost_of_sales'])) {
            return $debits - $credits;
        }

        // Liability, Equity, Revenue normal balance = Credit - Debit
        return $credits - $debits;
    }
}
