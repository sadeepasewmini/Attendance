<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfitLossStatement extends Model
{
    use HasFactory;

    protected $fillable = [
        'statement_title',
        'company_name',
        'financial_year',
        'reporting_month',
        'period_start',
        'period_end',
        'statement_date',
        'total_revenue',
        'total_cost_of_sales',
        'gross_profit',
        'total_operating_expenses',
        'operating_profit',
        'total_finance_costs',
        'profit_before_tax',
        'income_tax_expense',
        'net_profit_after_tax',
        'status',
        'prepared_by',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'statement_date' => 'date',
        'approved_at' => 'datetime',
        'total_revenue' => 'decimal:2',
        'total_cost_of_sales' => 'decimal:2',
        'gross_profit' => 'decimal:2',
        'total_operating_expenses' => 'decimal:2',
        'operating_profit' => 'decimal:2',
        'total_finance_costs' => 'decimal:2',
        'profit_before_tax' => 'decimal:2',
        'income_tax_expense' => 'decimal:2',
        'net_profit_after_tax' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ProfitLossStatementItem::class)->orderBy('sort_order');
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Recalculate totals from items and save statement.
     */
    public function recalculateTotals(): self
    {
        $revenue = (float) $this->items()->where('section', 'revenue')->sum('amount');
        $costOfSales = (float) $this->items()->where('section', 'cost_of_sales')->sum('amount');
        $grossProfit = $revenue - $costOfSales;

        $opExpenses = (float) $this->items()->where('section', 'operating_expense')->sum('amount');
        $operatingProfit = $grossProfit - $opExpenses;

        $financeCosts = (float) $this->items()->where('section', 'finance_expense')->sum('amount');
        $pbt = $operatingProfit - $financeCosts;

        $taxExpense = (float) $this->income_tax_expense;
        $npat = $pbt - $taxExpense;

        $this->update([
            'total_revenue' => $revenue,
            'total_cost_of_sales' => $costOfSales,
            'gross_profit' => $grossProfit,
            'total_operating_expenses' => $opExpenses,
            'operating_profit' => $operatingProfit,
            'total_finance_costs' => $financeCosts,
            'profit_before_tax' => $pbt,
            'net_profit_after_tax' => $npat,
        ]);

        return $this;
    }
}
