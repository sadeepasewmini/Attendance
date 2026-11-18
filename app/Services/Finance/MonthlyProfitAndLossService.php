<?php

namespace App\Services\Finance;

use App\Models\Finance\AccountingPeriod;
use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\MonthlyPlLine;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\Finance\PlAuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MonthlyProfitAndLossService
{
    /**
     * Retrieve or initialize a monthly P&L statement.
     */
    public function getOrInitializeStatement(int $year, int $month): MonthlyPlStatement
    {
        $statement = MonthlyPlStatement::where('year', $year)
            ->where('month', $month)
            ->first();

        if (! $statement) {
            $statement = $this->initializeStatement($year, $month);
        } elseif ($statement->status === 'draft') {
            $this->ensureCategoriesSynchronized($statement);
        }

        return $statement->load(['lines.attachments', 'finalizer', 'reopener']);
    }

    /**
     * Initialize statement with standard categories and synchronized transactions/payroll.
     */
    public function initializeStatement(int $year, int $month): MonthlyPlStatement
    {
        return DB::transaction(function () use ($year, $month) {
            $taxRate = (float) FinanceSetting::get('corporate_tax_rate', 30.00);

            $statement = MonthlyPlStatement::create([
                'year' => $year,
                'month' => $month,
                'currency_code' => FinanceSetting::get('currency', 'LKR'),
                'status' => 'draft',
                'tax_rate_percent' => $taxRate,
            ]);

            // 1. Standard Income Lines
            $incomeCategories = FinanceCategory::where('type', 'income')->get();
            $sortOrder = 1;
            foreach ($incomeCategories as $cat) {
                // Sum any recorded transactions for this month and category
                $txSum = (float) FinanceTransaction::where('category_id', $cat->id)
                    ->whereYear('accounting_month', $year)
                    ->whereMonth('accounting_month', $month)
                    ->sum('amount');

                MonthlyPlLine::create([
                    'statement_id' => $statement->id,
                    'section' => 'income',
                    'label' => $cat->name,
                    'is_standard' => true,
                    'amount' => $txSum,
                    'sort_order' => $sortOrder++,
                ]);
            }

            // 2. Standard Expense Lines
            $expenseCategories = FinanceCategory::where('type', 'expense')->get();
            $periodDate = Carbon::createFromDate($year, $month, 1)->format('Y-m-d');
            $payroll = Payroll::whereDate('payroll_month', $periodDate)->first();

            foreach ($expenseCategories as $cat) {
                $amount = 0.00;
                $isLinked = false;
                $linkSource = null;

                if ((in_array($cat->code, ['EXP-SAL', 'EXP-SALARY'], true) || str_contains(strtolower($cat->name), 'salary')) && $payroll) {
                    $amount = (float) $payroll->total_company_cost;
                    $isLinked = true;
                    $linkSource = 'Monthly Payroll #'.$payroll->id;
                } else {
                    $amount = (float) FinanceTransaction::where('category_id', $cat->id)
                        ->whereYear('accounting_month', $year)
                        ->whereMonth('accounting_month', $month)
                        ->sum('amount');
                }

                MonthlyPlLine::create([
                    'statement_id' => $statement->id,
                    'section' => 'expense',
                    'label' => $cat->name,
                    'is_standard' => true,
                    'is_linked' => $isLinked,
                    'link_source' => $linkSource,
                    'amount' => $amount,
                    'sort_order' => $sortOrder++,
                ]);
            }

            $this->recalculateStatementTotals($statement);

            return $statement;
        });
    }

    /**
     * Recalculate totals for a monthly statement.
     */
    public function recalculateStatementTotals(MonthlyPlStatement $statement): void
    {
        $totalIncome = (float) $statement->lines()->where('section', 'income')->sum('amount');
        $totalExpenses = (float) $statement->lines()->where('section', 'expense')->sum('amount');
        $netProfit = round($totalIncome - $totalExpenses, 2);

        $taxRate = (float) ($statement->tax_rate_percent ?: 30.00);
        $taxExpense = $netProfit > 0 ? round($netProfit * ($taxRate / 100.0), 2) : 0.00;
        $netEarnings = round($netProfit - $taxExpense, 2);

        $statement->update([
            'total_income' => $totalIncome,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
            'tax_expense' => $taxExpense,
            'net_earnings' => $netEarnings,
        ]);
    }

    /**
     * Lock/Finalize a statement period.
     */
    public function lockStatement(MonthlyPlStatement $statement, int $userId): void
    {
        DB::transaction(function () use ($statement, $userId) {
            $statement->update([
                'status' => 'finalized',
                'finalized_by' => $userId,
                'finalized_at' => now(),
            ]);

            $periodKey = sprintf('%04d-%02d', $statement->year, $statement->month);
            AccountingPeriod::updateOrCreate(
                ['period_key' => $periodKey],
                [
                    'year' => $statement->year,
                    'month' => $statement->month,
                    'is_locked' => true,
                    'locked_at' => now(),
                    'locked_by' => $userId,
                ]
            );

            PlAuditLog::create([
                'statement_id' => $statement->id,
                'action' => 'locked',
                'reason' => 'Statement finalized and period locked by Super Admin',
                'user_id' => $userId,
                'ip_address' => request()->ip(),
            ]);

            FinanceAuditLog::log(
                actionType: 'period_locked',
                module: 'pl_statement',
                recordId: $statement->id,
                recordType: MonthlyPlStatement::class,
                newValue: ['status' => 'finalized', 'year' => $statement->year, 'month' => $statement->month],
                reason: 'Period locked'
            );
        });
    }

    /**
     * Reopen a locked statement with mandatory reason.
     */
    public function reopenStatement(MonthlyPlStatement $statement, int $userId, string $reason): void
    {
        DB::transaction(function () use ($statement, $userId, $reason) {
            $statement->update([
                'status' => 'draft',
                'reopened_by' => $userId,
                'reopened_at' => now(),
                'reopen_reason' => $reason,
            ]);

            $periodKey = sprintf('%04d-%02d', $statement->year, $statement->month);
            $period = AccountingPeriod::where('period_key', $periodKey)->first();
            if ($period) {
                $period->update([
                    'is_locked' => false,
                    'reopened_at' => now(),
                    'reopened_by' => $userId,
                    'reopen_reason' => $reason,
                ]);
            }

            PlAuditLog::create([
                'statement_id' => $statement->id,
                'action' => 'reopened',
                'reason' => $reason,
                'user_id' => $userId,
                'ip_address' => request()->ip(),
            ]);

            FinanceAuditLog::log(
                actionType: 'period_reopened',
                module: 'pl_statement',
                recordId: $statement->id,
                recordType: MonthlyPlStatement::class,
                newValue: ['status' => 'draft', 'year' => $statement->year, 'month' => $statement->month],
                reason: $reason
            );
        });
    }

    /**
     * Ensure all current active finance categories are synchronized into a draft P&L statement.
     */
    public function ensureCategoriesSynchronized(MonthlyPlStatement $statement): void
    {
        if ($statement->status !== 'draft') {
            return;
        }

        $changed = false;
        $categories = FinanceCategory::all();

        // 1. Ensure all active categories exist as lines
        foreach ($categories as $cat) {
            $exists = $statement->lines()
                ->where('section', $cat->type)
                ->where('label', $cat->name)
                ->exists();

            if (! $exists) {
                $amount = 0.00;
                $isLinked = false;
                $linkSource = null;

                if (in_array($cat->code, ['EXP-SAL', 'EXP-SALARY'], true) || str_contains(strtolower($cat->name), 'salary')) {
                    $periodDate = Carbon::createFromDate($statement->year, $statement->month, 1)->format('Y-m-d');
                    $payroll = Payroll::whereDate('payroll_month', $periodDate)->first();
                    if ($payroll) {
                        $amount = (float) $payroll->total_company_cost;
                        $isLinked = true;
                        $linkSource = 'Monthly Payroll #'.$payroll->id;
                    }
                } else {
                    $amount = (float) FinanceTransaction::where('category_id', $cat->id)
                        ->whereYear('accounting_month', $statement->year)
                        ->whereMonth('accounting_month', $statement->month)
                        ->sum('amount');
                }

                $maxSort = $statement->lines()->where('section', $cat->type)->max('sort_order') ?? 0;

                MonthlyPlLine::create([
                    'statement_id' => $statement->id,
                    'section' => $cat->type,
                    'label' => $cat->name,
                    'is_standard' => true,
                    'is_linked' => $isLinked,
                    'link_source' => $linkSource,
                    'amount' => $amount,
                    'sort_order' => $maxSort + 1,
                ]);

                $changed = true;
            }
        }

        // 2. Remove standard lines whose categories no longer exist in FinanceCategory (if amount is 0 and no attachments)
        $standardLines = $statement->lines()->where('is_standard', true)->get();
        $validLabels = $categories->pluck('name')->toArray();

        foreach ($standardLines as $line) {
            if (! in_array($line->label, $validLabels, true)) {
                if ((float) $line->amount == 0.00 && $line->attachments()->count() === 0) {
                    $line->delete();
                    $changed = true;
                }
            }
        }

        if ($changed) {
            $this->recalculateStatementTotals($statement);
            $statement->refresh();
        }
    }

    /**
     * Synchronize newly added category across all open/draft P&L statements.
     */
    public function syncCategoryCreated(FinanceCategory $category): void
    {
        $statements = MonthlyPlStatement::where('status', 'draft')->get();

        foreach ($statements as $statement) {
            $exists = $statement->lines()
                ->where('section', $category->type)
                ->where('label', $category->name)
                ->exists();

            if (! $exists) {
                $amount = 0.00;
                $isLinked = false;
                $linkSource = null;

                if (in_array($category->code, ['EXP-SAL', 'EXP-SALARY'], true) || str_contains(strtolower($category->name), 'salary')) {
                    $periodDate = Carbon::createFromDate($statement->year, $statement->month, 1)->format('Y-m-d');
                    $payroll = Payroll::whereDate('payroll_month', $periodDate)->first();
                    if ($payroll) {
                        $amount = (float) $payroll->total_company_cost;
                        $isLinked = true;
                        $linkSource = 'Monthly Payroll #'.$payroll->id;
                    }
                } else {
                    $amount = (float) FinanceTransaction::where('category_id', $category->id)
                        ->whereYear('accounting_month', $statement->year)
                        ->whereMonth('accounting_month', $statement->month)
                        ->sum('amount');
                }

                $maxSort = $statement->lines()->where('section', $category->type)->max('sort_order') ?? 0;

                MonthlyPlLine::create([
                    'statement_id' => $statement->id,
                    'section' => $category->type,
                    'label' => $category->name,
                    'is_standard' => true,
                    'is_linked' => $isLinked,
                    'link_source' => $linkSource,
                    'amount' => $amount,
                    'sort_order' => $maxSort + 1,
                ]);

                $this->recalculateStatementTotals($statement);
            }
        }
    }

    /**
     * Synchronize updated category across all open/draft P&L statements.
     */
    public function syncCategoryUpdated(FinanceCategory $category, string $oldName): void
    {
        $statements = MonthlyPlStatement::where('status', 'draft')->get();

        foreach ($statements as $statement) {
            $lines = $statement->lines()
                ->where('label', $oldName)
                ->get();

            foreach ($lines as $line) {
                $amount = (float) FinanceTransaction::where('category_id', $category->id)
                    ->whereYear('accounting_month', $statement->year)
                    ->whereMonth('accounting_month', $statement->month)
                    ->sum('amount');

                $line->update([
                    'label' => $category->name,
                    'section' => $category->type,
                    'amount' => $line->is_linked ? $line->amount : $amount,
                ]);
            }

            $this->recalculateStatementTotals($statement);
        }
    }

    /**
     * Synchronize deleted category across all open/draft P&L statements.
     */
    public function syncCategoryDeleted(FinanceCategory $category): void
    {
        $statements = MonthlyPlStatement::where('status', 'draft')->get();

        foreach ($statements as $statement) {
            $deletedCount = $statement->lines()
                ->where('label', $category->name)
                ->delete();

            if ($deletedCount > 0) {
                $this->recalculateStatementTotals($statement);
            }
        }
    }

    /**
     * Compute YTD financial performance up to given month according to Sri Lankan FY (April - March).
     */
    public function getYtdSummary(int $year, int $month): array
    {
        $fyStartMonth = (int) FinanceSetting::get('fy_start_month', 4);

        if ($month >= $fyStartMonth) {
            $fyStartYear = $year;
            $fyLabel = sprintf('FY %d/%d', $year, $year + 1);
        } else {
            $fyStartYear = $year - 1;
            $fyLabel = sprintf('FY %d/%d', $year - 1, $year);
        }

        $fyEndYear = $fyStartYear + 1;
        $fyLabelShort = sprintf('FY %d/%02d', $fyStartYear, $fyEndYear % 100);
        $assessmentYear = sprintf('%d/%02d', $fyStartYear, $fyEndYear % 100);
        $assessmentYearFull = sprintf('%d/%d', $fyStartYear, $fyEndYear);
        $periodDescription = sprintf('1 April %d to 31 March %d', $fyStartYear, $fyEndYear);

        // Collect all months from start of FY to target month
        $monthsToAggregate = [];
        $curr = Carbon::createFromDate($fyStartYear, $fyStartMonth, 1);
        $target = Carbon::createFromDate($year, $month, 1);

        while ($curr->lessThanOrEqualTo($target)) {
            $monthsToAggregate[] = [
                'year' => $curr->year,
                'month' => $curr->month,
                'label' => $curr->format('M Y'),
            ];
            $curr->addMonth();
        }

        $statements = MonthlyPlStatement::where(function ($q) use ($monthsToAggregate) {
            foreach ($monthsToAggregate as $m) {
                $q->orWhere(function ($sub) use ($m) {
                    $sub->where('year', $m['year'])->where('month', $m['month']);
                });
            }
        })->with('lines')->get();

        $ytdIncome = 0;
        $ytdExpenses = 0;
        $ytdNetProfit = 0;
        $ytdTax = 0;
        $ytdEarnings = 0;

        $incomeBreakdown = [];
        $expenseBreakdown = [];

        foreach ($statements as $st) {
            $ytdIncome += (float) $st->total_income;
            $ytdExpenses += (float) $st->total_expenses;
            $ytdNetProfit += (float) $st->net_profit;
            $ytdTax += (float) $st->tax_expense;
            $ytdEarnings += (float) $st->net_earnings;

            foreach ($st->lines as $line) {
                if ($line->section === 'income') {
                    $incomeBreakdown[$line->label] = ($incomeBreakdown[$line->label] ?? 0) + (float) $line->amount;
                } else {
                    $expenseBreakdown[$line->label] = ($expenseBreakdown[$line->label] ?? 0) + (float) $line->amount;
                }
            }
        }

        return [
            'fy_label' => $fyLabel,
            'fy_label_short' => $fyLabelShort,
            'assessment_year' => $assessmentYear,
            'assessment_year_full' => $assessmentYearFull,
            'period_description' => $periodDescription,
            'fy_start_year' => $fyStartYear,
            'fy_end_year' => $fyEndYear,
            'months_count' => count($monthsToAggregate),
            'months' => $monthsToAggregate,
            'ytd_income' => round($ytdIncome, 2),
            'ytd_expenses' => round($ytdExpenses, 2),
            'ytd_net_profit' => round($ytdNetProfit, 2),
            'ytd_tax' => round($ytdTax, 2),
            'ytd_net_earnings' => round($ytdEarnings, 2),
            'income_breakdown' => $incomeBreakdown,
            'expense_breakdown' => $expenseBreakdown,
        ];
    }
}
