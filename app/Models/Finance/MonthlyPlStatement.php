<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyPlStatement extends Model
{
    protected $fillable = [
        'year',
        'month',
        'currency_code',
        'status',
        'total_income',
        'total_expenses',
        'net_profit',
        'tax_rate_percent',
        'tax_expense',
        'net_earnings',
        'notes',
        'finalized_by',
        'finalized_at',
        'reopened_by',
        'reopened_at',
        'reopen_reason',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'total_income' => 'decimal:2',
        'total_expenses' => 'decimal:2',
        'net_profit' => 'decimal:2',
        'tax_rate_percent' => 'decimal:2',
        'tax_expense' => 'decimal:2',
        'net_earnings' => 'decimal:2',
        'finalized_at' => 'datetime',
        'reopened_at' => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(MonthlyPlLine::class, 'statement_id')->orderBy('sort_order');
    }

    public function incomeLines(): HasMany
    {
        return $this->hasMany(MonthlyPlLine::class, 'statement_id')->where('section', 'income')->orderBy('sort_order');
    }

    public function expenseLines(): HasMany
    {
        return $this->hasMany(MonthlyPlLine::class, 'statement_id')->where('section', 'expense')->orderBy('sort_order');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function reopener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(PlAuditLog::class, 'statement_id')->latest();
    }

    public function isLocked(): bool
    {
        if ($this->status === 'finalized') {
            return true;
        }

        return AccountingPeriod::isPeriodLocked($this->year, $this->month);
    }

    public function getOperatingMarginAttribute(): float
    {
        $income = (float) $this->total_income;
        if ($income <= 0.0) {
            return 0.0;
        }

        return round(((float) $this->net_profit / $income) * 100.0, 2);
    }

    public function getNetProfitMarginAttribute(): float
    {
        $income = (float) $this->total_income;
        if ($income <= 0.0) {
            return 0.0;
        }

        return round(((float) $this->net_earnings / $income) * 100.0, 2);
    }
}
