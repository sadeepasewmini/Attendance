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
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class FinanceSynchronizationService
{
    public function __construct(
        protected FinanceSettings $settings
    ) {}

    /**
     * Check whether an accounting month is locked/finalized.
     */
    public function isPeriodLocked(int $year, int $month): bool
    {
        if (AccountingPeriod::isPeriodLocked($year, $month)) {
            return true;
        }

        return MonthlyPlStatement::where('year', $year)
            ->where('month', $month)
            ->where('status', 'finalized')
            ->exists();
    }

    /**
     * Resolve applicable corporate tax rate from active settings and April-March tax configuration.
     */
    public function resolveTaxRate(?CarbonInterface $periodDate = null): float
    {
        if ($this->settings->get('corporate_tax_rate') !== null) {
            return $this->settings->getCorporateTaxRate();
        }

        $config = TaxConfiguration::forDate($periodDate);
        if ($config && $config->is_active) {
            return (float) $config->standard_rate_percent;
        }

        return $this->settings->getCorporateTaxRate();
    }

    /**
     * Calculate profit margin percentage safely without division by zero.
     */
    public function calculateMarginPercent(float $profit, float $income): float
    {
        if ($income <= 0.0) {
            return 0.0;
        }

        return round(($profit / $income) * 100.0, 2);
    }

    /**
     * Retrieve or initialize a monthly P&L statement with categories and active settings synchronized.
     */
    public function getOrInitializeStatement(int $year, int $month): MonthlyPlStatement
    {
        $statement = MonthlyPlStatement::where('year', $year)
            ->where('month', $month)
            ->first();

        if (! $statement) {
            $statement = $this->initializeStatement($year, $month);
        } else {
            if ($statement->status === 'draft') {
                $this->ensureCategoriesSynchronized($statement);
            }

            $activeTax = $this->resolveTaxRate(Carbon::createFromDate($year, $month, 1));
            $activeCurr = $this->settings->getCurrencyCode();
            if ((float) $statement->tax_rate_percent !== $activeTax || $statement->currency_code !== $activeCurr) {
                $statement->tax_rate_percent = $activeTax;
                $statement->currency_code = $activeCurr;
                $this->recalculateStatementTotals($statement);
            }
        }

        return $statement->load(['lines.attachments', 'finalizer', 'reopener']);
    }

    /**
     * Initialize a new monthly P&L statement from Income, Expense, and Payroll records.
     */
    public function initializeStatement(int $year, int $month): MonthlyPlStatement
    {
        return DB::transaction(function () use ($year, $month) {
            $periodDate = Carbon::createFromDate($year, $month, 1);
            $taxRate = $this->resolveTaxRate($periodDate);

            $statement = MonthlyPlStatement::create([
                'year' => $year,
                'month' => $month,
                'currency_code' => $this->settings->getCurrencyCode(),
                'status' => 'draft',
                'tax_rate_percent' => $taxRate,
            ]);

            $sortOrder = 1;

            foreach (FinanceCategory::where('type', 'income')->get() as $cat) {
                $txSum = $this->sumCategoryTransactions($cat->id, $year, $month);

                MonthlyPlLine::create([
                    'statement_id' => $statement->id,
                    'section' => 'income',
                    'label' => $cat->name,
                    'is_standard' => true,
                    'amount' => $txSum,
                    'sort_order' => $sortOrder++,
                ]);
            }

            $payroll = Payroll::whereDate('payroll_month', $periodDate->toDateString())->first();

            foreach (FinanceCategory::where('type', 'expense')->get() as $cat) {
                $amount = 0.00;
                $isLinked = false;
                $linkSource = null;

                if ($this->isSalaryCategory($cat) && $payroll) {
                    $amount = (float) $payroll->total_company_cost;
                    $isLinked = true;
                    $linkSource = 'Monthly Payroll #'.$payroll->id;
                } else {
                    $amount = $this->sumCategoryTransactions($cat->id, $year, $month);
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
     * Recalculate monthly P&L totals and synchronize the period TaxAssessment without circularity.
     */
    public function recalculateStatementAndTax(
        MonthlyPlStatement $statement,
        bool $createTaxIfMissing = false,
        bool $allowConfirmedTaxUpdate = true,
        ?string $auditReason = null,
        bool $allowZeroLinesOverwrite = true
    ): MonthlyPlStatement {
        return DB::transaction(function () use ($statement, $createTaxIfMissing, $allowZeroLinesOverwrite) {
            $linesCount = $statement->lines()->count();
            $lineIncome = round((float) $statement->lines()->where('section', 'income')->sum('amount'), 2);
            $lineExpenses = round((float) $statement->lines()->where('section', 'expense')->sum('amount'), 2);

            if ($linesCount > 0 && ($allowZeroLinesOverwrite || $lineIncome > 0 || $lineExpenses > 0)) {
                $totalIncome = $lineIncome;
                $totalExpenses = $lineExpenses;
            } else {
                $totalIncome = round((float) $statement->total_income, 2);
                $totalExpenses = round((float) $statement->total_expenses, 2);
            }

            // Accounting Profit Before Tax depends strictly on operating income and expenses (no circularity with Tax).
            // Corporate income tax is assessed annually (April-March Year of Assessment), NOT deducted 30% monthly.
            $netProfit = round($totalIncome - $totalExpenses, 2);
            $periodCarbon = Carbon::createFromDate((int) $statement->year, (int) $statement->month, 1);
            $assessmentRange = TaxConfiguration::getAssessmentYearRange($periodCarbon);
            $taxRate = $this->resolveTaxRate($periodCarbon);
            $taxExpense = 0.00;
            $netEarnings = $netProfit;

            $statement->update([
                'currency_code' => $this->settings->getCurrencyCode(),
                'tax_rate_percent' => $taxRate,
                'total_income' => $totalIncome,
                'total_expenses' => $totalExpenses,
                'net_profit' => $netProfit,
                'tax_expense' => $taxExpense,
                'net_earnings' => $netEarnings,
            ]);

            if ($createTaxIfMissing) {
                app(AnnualTaxService::class)->syncAnnualAssessment($assessmentRange['label_short'], createIfMissing: true);
            } else {
                app(AnnualTaxService::class)->syncAnnualAssessment($assessmentRange['label_short'], createIfMissing: false);
            }

            return $statement->fresh();
        });
    }

    /**
     * Legacy-compatible entry point for recalculating P&L totals and syncing any existing TaxAssessment.
     */
    public function recalculateStatementTotals(MonthlyPlStatement $statement): void
    {
        $this->recalculateStatementAndTax($statement, createTaxIfMissing: false, allowConfirmedTaxUpdate: true);
    }

    /**
     * Synchronize TaxAssessment for a month using accounting profit before tax and active configuration.
     *
     * @return array{tax_rate: float, tax_payable: float, assessment: ?TaxAssessment}
     */
    public function syncTaxAssessmentFromProfit(
        int $year,
        int $month,
        float $accountingProfitBeforeTax,
        bool $createIfMissing = false,
        bool $allowConfirmedUpdate = true,
        ?string $auditReason = null
    ): array {
        $periodCarbon = Carbon::createFromDate($year, $month, 1);
        $periodDate = $periodCarbon->toDateString();
        $assessmentRange = TaxConfiguration::getAssessmentYearRange($periodCarbon);
        $taxConfig = TaxConfiguration::forDate($periodCarbon);
        $taxRate = $this->resolveTaxRate($periodCarbon);
        $financialYear = $taxConfig ? $taxConfig->tax_year : $assessmentRange['label_short'];

        $assessment = TaxAssessment::with(['adjustments', 'payments'])
            ->where('period_month', $periodDate)
            ->first();

        if (! $assessment) {
            $taxableProfit = round($accountingProfitBeforeTax, 2);
            $estimatedTax = $taxableProfit > 0 ? round($taxableProfit * ($taxRate / 100.0), 2) : 0.00;

            if ($createIfMissing) {
                $assessment = TaxAssessment::create([
                    'financial_year' => $financialYear,
                    'period_month' => $periodDate,
                    'accounting_profit_before_tax' => $accountingProfitBeforeTax,
                    'net_tax_adjustments' => 0.00,
                    'taxable_profit' => $taxableProfit,
                    'applicable_tax_rate' => $taxRate,
                    'estimated_tax_payable' => $estimatedTax,
                    'tax_credits' => 0.00,
                    'tax_payments' => 0.00,
                    'outstanding_tax' => $estimatedTax,
                    'status' => 'estimated',
                ]);
            }

            return [
                'tax_rate' => $taxRate,
                'tax_payable' => $estimatedTax,
                'assessment' => $assessment,
            ];
        }

        if (! $allowConfirmedUpdate && in_array($assessment->status, ['confirmed', 'paid'], true)) {
            return [
                'tax_rate' => (float) $assessment->applicable_tax_rate,
                'tax_payable' => (float) $assessment->estimated_tax_payable,
                'assessment' => $assessment,
            ];
        }

        $oldSnapshot = $assessment->only([
            'accounting_profit_before_tax',
            'net_tax_adjustments',
            'taxable_profit',
            'applicable_tax_rate',
            'estimated_tax_payable',
            'outstanding_tax',
            'status',
        ]);

        $netAdjustments = $this->resolveNetTaxAdjustments($assessment);
        $taxableProfit = round($accountingProfitBeforeTax + $netAdjustments, 2);
        $estimatedTax = $taxableProfit > 0 ? round($taxableProfit * ($taxRate / 100.0), 2) : 0.00;
        $totalPaid = $this->resolveTotalTaxPaid($assessment);
        $taxCredits = (float) $assessment->tax_credits;
        $outstanding = max(0.00, round($estimatedTax - $totalPaid - $taxCredits, 2));

        $newStatus = $assessment->status;
        if ($totalPaid > 0 && $outstanding <= 0.01) {
            $newStatus = 'paid';
        } elseif ($assessment->status === 'paid' && $outstanding > 0.01) {
            $newStatus = 'confirmed';
        }

        $assessment->fill([
            'financial_year' => $financialYear,
            'accounting_profit_before_tax' => $accountingProfitBeforeTax,
            'net_tax_adjustments' => $netAdjustments,
            'taxable_profit' => $taxableProfit,
            'applicable_tax_rate' => $taxRate,
            'estimated_tax_payable' => $estimatedTax,
            'tax_payments' => $totalPaid,
            'outstanding_tax' => $outstanding,
            'status' => $newStatus,
        ]);

        if ($assessment->isDirty()) {
            $assessment->save();

            if ($auditReason !== null) {
                FinanceAuditLog::log(
                    actionType: 'tax_assessment_synced',
                    module: 'tax',
                    recordId: $assessment->id,
                    recordType: TaxAssessment::class,
                    oldValue: $oldSnapshot,
                    newValue: $assessment->only(array_keys($oldSnapshot)),
                    reason: $auditReason
                );
            }
        }

        return [
            'tax_rate' => $taxRate,
            'tax_payable' => $estimatedTax,
            'assessment' => $assessment,
        ];
    }

    /**
     * Recalculate a TaxAssessment after payment or tax adjustment changes.
     * Annual assessments use the combined April-March Y/A profit; monthly P&L net profit is never reduced by 30%.
     */
    public function recalculateTaxAssessment(
        TaxAssessment $assessment,
        ?string $auditReason = null,
        bool $recomputeAdjustmentsFromRows = false
    ): TaxAssessment {
        if ($assessment->assessment_scope === 'annual') {
            $updated = app(AnnualTaxService::class)->recalculateAnnualAssessment($assessment);
            if ($auditReason !== null) {
                FinanceAuditLog::log(
                    actionType: 'tax_assessment_synced',
                    module: 'tax',
                    recordId: $updated->id,
                    recordType: TaxAssessment::class,
                    newValue: $updated->only(['accounting_profit_before_tax', 'net_tax_adjustments', 'taxable_profit', 'applicable_tax_rate', 'estimated_tax_payable', 'tax_payments', 'outstanding_tax', 'status']),
                    reason: $auditReason
                );
            }

            return $updated;
        }

        return DB::transaction(function () use ($assessment, $auditReason, $recomputeAdjustmentsFromRows) {
            $assessment->unsetRelation('adjustments');
            $assessment->unsetRelation('payments');
            $assessment->load(['adjustments', 'payments']);

            $oldSnapshot = $assessment->only([
                'accounting_profit_before_tax',
                'net_tax_adjustments',
                'taxable_profit',
                'applicable_tax_rate',
                'estimated_tax_payable',
                'tax_payments',
                'outstanding_tax',
                'status',
            ]);

            $periodCarbon = $assessment->period_month ? Carbon::parse($assessment->period_month) : Carbon::now()->startOfMonth();
            $statement = MonthlyPlStatement::where('year', $periodCarbon->year)
                ->where('month', $periodCarbon->month)
                ->first();

            $profitBeforeTax = $statement
                ? (float) $statement->net_profit
                : (float) $assessment->accounting_profit_before_tax;

            $taxRate = $this->resolveTaxRate($periodCarbon);
            $netAdjustments = $this->resolveNetTaxAdjustments($assessment, $recomputeAdjustmentsFromRows);
            $taxableProfit = round($profitBeforeTax + $netAdjustments, 2);
            $estimatedTax = $taxableProfit > 0 ? round($taxableProfit * ($taxRate / 100.0), 2) : 0.00;
            $totalPaid = $this->resolveTotalTaxPaid($assessment);
            $taxCredits = (float) $assessment->tax_credits;
            $outstanding = max(0.00, round($estimatedTax - $totalPaid - $taxCredits, 2));

            $newStatus = $assessment->status;
            if ($totalPaid > 0 && $outstanding <= 0.01) {
                $newStatus = 'paid';
            } elseif ($totalPaid > 0 && $outstanding > 0.01) {
                $newStatus = 'confirmed';
            } elseif ($assessment->status === 'paid' && $outstanding > 0.01) {
                $newStatus = 'estimated';
            }

            $assessment->update([
                'accounting_profit_before_tax' => $profitBeforeTax,
                'net_tax_adjustments' => $netAdjustments,
                'taxable_profit' => $taxableProfit,
                'applicable_tax_rate' => $taxRate,
                'estimated_tax_payable' => $estimatedTax,
                'tax_payments' => $totalPaid,
                'outstanding_tax' => $outstanding,
                'status' => $newStatus,
            ]);

            if ($auditReason !== null) {
                FinanceAuditLog::log(
                    actionType: 'tax_assessment_synced',
                    module: 'tax',
                    recordId: $assessment->id,
                    recordType: TaxAssessment::class,
                    oldValue: $oldSnapshot,
                    newValue: $assessment->only(array_keys($oldSnapshot)),
                    reason: $auditReason
                );
            }

            return $assessment->fresh();
        });
    }

    /**
     * Reconcile an unapproved ('estimated') TaxAssessment passively when viewing Tax / Dashboard / Reports.
     * Never deducts monthly 30% tax from MonthlyPlStatement.
     */
    public function reconcileDraftAssessmentWithStatement(TaxAssessment $assessment, ?MonthlyPlStatement $statement): TaxAssessment
    {
        if ($assessment->assessment_scope === 'annual') {
            return app(AnnualTaxService::class)->recalculateAnnualAssessment($assessment);
        }

        if (! $statement || $assessment->status !== 'estimated') {
            return $assessment;
        }

        $periodDate = Carbon::createFromDate($statement->year, $statement->month, 1);
        $taxRate = $this->resolveTaxRate($periodDate);
        $netAdjustments = $this->resolveNetTaxAdjustments($assessment);
        $expectedProfit = (float) $statement->net_profit;
        $expectedTaxable = round($expectedProfit + $netAdjustments, 2);
        $expectedTax = $expectedTaxable > 0 ? round($expectedTaxable * ($taxRate / 100.0), 2) : 0.00;
        $totalPaid = $this->resolveTotalTaxPaid($assessment);
        $expectedOutstanding = max(0.00, round($expectedTax - $totalPaid - (float) $assessment->tax_credits, 2));

        $needsUpdate = abs((float) $assessment->accounting_profit_before_tax - $expectedProfit) > 0.009
            || abs((float) $assessment->applicable_tax_rate - $taxRate) > 0.009
            || abs((float) $assessment->taxable_profit - $expectedTaxable) > 0.009
            || abs((float) $assessment->estimated_tax_payable - $expectedTax) > 0.009
            || abs((float) $assessment->outstanding_tax - $expectedOutstanding) > 0.009;

        if ($needsUpdate) {
            $assessment->update([
                'accounting_profit_before_tax' => $expectedProfit,
                'net_tax_adjustments' => $netAdjustments,
                'taxable_profit' => $expectedTaxable,
                'applicable_tax_rate' => $taxRate,
                'estimated_tax_payable' => $expectedTax,
                'tax_payments' => $totalPaid,
                'outstanding_tax' => $expectedOutstanding,
            ]);
        }

        return $assessment->fresh();
    }

    /**
     * Synchronize P&L and Tax after a FinanceTransaction is created.
     */
    public function syncTransactionCreated(FinanceTransaction $transaction, float $categorySumBefore): void
    {
        $category = $transaction->category ?: FinanceCategory::find($transaction->category_id);
        if (! $category) {
            return;
        }

        $date = Carbon::parse($transaction->accounting_month ?? $transaction->transaction_date);
        $this->syncCategoryPeriod($category, $date->year, $date->month, $categorySumBefore, "Synced after creating {$transaction->type} transaction #{$transaction->id}");
    }

    /**
     * Synchronize P&L and Tax after a FinanceTransaction is updated (handles same-period or cross-period/category moves).
     */
    public function syncTransactionUpdated(
        FinanceTransaction $transaction,
        int $oldCategoryId,
        int $oldYear,
        int $oldMonth,
        float $oldCategorySumBefore,
        float $newCategorySumBefore
    ): void {
        $newDate = Carbon::parse($transaction->accounting_month ?? $transaction->transaction_date);
        $newCategory = $transaction->category ?: FinanceCategory::find($transaction->category_id);
        $oldCategory = FinanceCategory::find($oldCategoryId);

        $sameBucket = ($oldCategoryId === (int) $transaction->category_id)
            && ($oldYear === $newDate->year)
            && ($oldMonth === $newDate->month);

        if ($sameBucket && $newCategory) {
            $this->syncCategoryPeriod($newCategory, $newDate->year, $newDate->month, $newCategorySumBefore, "Synced after updating {$transaction->type} transaction #{$transaction->id}");

            return;
        }

        if ($oldCategory) {
            $this->syncCategoryPeriod($oldCategory, $oldYear, $oldMonth, $oldCategorySumBefore, "Synced source period after moving transaction #{$transaction->id}");
        }

        if ($newCategory) {
            $this->syncCategoryPeriod($newCategory, $newDate->year, $newDate->month, $newCategorySumBefore, "Synced destination period after moving transaction #{$transaction->id}");
        }
    }

    /**
     * Synchronize P&L and Tax after a FinanceTransaction is deleted.
     */
    public function syncTransactionDeleted(int $categoryId, int $year, int $month, float $categorySumBefore): void
    {
        $category = FinanceCategory::find($categoryId);
        if (! $category) {
            return;
        }

        $this->syncCategoryPeriod($category, $year, $month, $categorySumBefore, "Synced after deleting {$category->type} transaction in {$category->name}");
    }

    /**
     * Update a category's P&L line and cascade to statement totals and TaxAssessment.
     */
    protected function syncCategoryPeriod(
        FinanceCategory $category,
        int $year,
        int $month,
        float $categorySumBefore,
        string $reason
    ): void {
        DB::transaction(function () use ($category, $year, $month, $categorySumBefore, $reason) {
            $statement = MonthlyPlStatement::where('year', $year)
                ->where('month', $month)
                ->first();

            if (! $statement) {
                $statement = $this->initializeStatement($year, $month);
            } else {
                if ($statement->status === 'draft') {
                    $this->ensureCategoriesSynchronized($statement);
                }

                $line = $statement->lines()
                    ->where('section', $category->type)
                    ->where('label', $category->name)
                    ->first();

                $txSumAfter = $this->sumCategoryTransactions($category->id, $year, $month);

                if (! $line) {
                    $maxSort = $statement->lines()->where('section', $category->type)->max('sort_order') ?? 0;
                    MonthlyPlLine::create([
                        'statement_id' => $statement->id,
                        'section' => $category->type,
                        'label' => $category->name,
                        'is_standard' => true,
                        'amount' => $txSumAfter,
                        'sort_order' => $maxSort + 1,
                    ]);
                } else {
                    // Preserve any pre-existing unbacked/legacy P&L line balance while tracking exact transaction delta.
                    $legacyOffset = round((float) $line->amount - $categorySumBefore, 2);
                    $newAmount = round($txSumAfter + $legacyOffset, 2);
                    $line->update(['amount' => $newAmount]);
                }
            }

            $this->recalculateStatementAndTax($statement, createTaxIfMissing: true, allowConfirmedTaxUpdate: true, auditReason: $reason);
        });
    }

    /**
     * Synchronize source Income/Expense records and Tax after a P&L line adjustment.
     */
    public function syncPlLineAdjusted(
        MonthlyPlStatement $statement,
        MonthlyPlLine $line,
        ?string $reason = null,
        ?string $originalLabel = null
    ): MonthlyPlStatement {
        return DB::transaction(function () use ($statement, $line, $reason, $originalLabel) {
            if (! ($line->is_linked && str_starts_with((string) $line->link_source, 'Monthly Payroll'))) {
                $category = FinanceCategory::where('type', $line->section)
                    ->whereRaw('LOWER(name) = ?', [strtolower(trim($line->label))])
                    ->first();

                if (! $category && $originalLabel !== null && trim($originalLabel) !== '') {
                    $category = FinanceCategory::where('type', $line->section)
                        ->whereRaw('LOWER(name) = ?', [strtolower(trim($originalLabel))])
                        ->first();
                }

                if ($category) {
                    $this->syncSourceTransactionsToLineAmount($statement, $category, (float) $line->amount, $reason);
                }
            }

            return $this->recalculateStatementAndTax(
                $statement,
                createTaxIfMissing: true,
                allowConfirmedTaxUpdate: true,
                auditReason: $reason ?: "Tax & P&L synchronized after updating line '{$line->label}'"
            );
        });
    }

    /**
     * Reconcile source transactions and Tax when a P&L line is deleted.
     */
    public function syncPlLineDeleted(MonthlyPlStatement $statement, string $section, string $label, ?string $reason = null): MonthlyPlStatement
    {
        return DB::transaction(function () use ($statement, $section, $label, $reason) {
            $category = FinanceCategory::where('type', $section)
                ->whereRaw('LOWER(name) = ?', [strtolower(trim($label))])
                ->first();

            if ($category) {
                $this->syncSourceTransactionsToLineAmount($statement, $category, 0.00, $reason ?: "Reversed source ledger for deleted P&L line '{$label}'");
            }

            return $this->recalculateStatementAndTax(
                $statement,
                createTaxIfMissing: true,
                allowConfirmedTaxUpdate: true,
                auditReason: $reason ?: "Tax & P&L synchronized after deleting line '{$label}'"
            );
        });
    }

    /**
     * Keep source FinanceTransaction records matching a P&L category line without creating duplicate rows.
     * In reopened periods, always append an audited adjustment/reversal transaction rather than altering prior entries.
     */
    protected function syncSourceTransactionsToLineAmount(
        MonthlyPlStatement $statement,
        FinanceCategory $category,
        float $targetAmount,
        ?string $reason = null
    ): void {
        $periodCarbon = Carbon::createFromDate($statement->year, $statement->month, 1);
        $accountingMonth = $periodCarbon->toDateString();
        $transactionDate = $periodCarbon->copy()->endOfMonth();
        if ($transactionDate->isFuture()) {
            $now = Carbon::now();
            $transactionDate = ($now->year === $statement->year && $now->month === $statement->month)
                ? $now->copy()->startOfDay()
                : $periodCarbon->copy();
        }
        $txDateStr = $transactionDate->toDateString();

        $isReopened = $statement->reopened_at !== null;
        $syncRef = sprintf('PNL-SYNC-%d-%d', $statement->id, $category->id);

        if (! $isReopened) {
            $nonSyncSum = (float) FinanceTransaction::where('category_id', $category->id)
                ->whereYear('accounting_month', $statement->year)
                ->whereMonth('accounting_month', $statement->month)
                ->where(function ($q) use ($syncRef) {
                    $q->whereNull('reference_number')
                        ->orWhere('reference_number', '!=', $syncRef);
                })
                ->sum('amount');

            $syncTx = FinanceTransaction::where('category_id', $category->id)
                ->whereYear('accounting_month', $statement->year)
                ->whereMonth('accounting_month', $statement->month)
                ->where('reference_number', $syncRef)
                ->first();

            $delta = round($targetAmount - $nonSyncSum, 2);

            if (abs($delta) < 0.01) {
                if ($syncTx) {
                    $old = $syncTx->toArray();
                    $syncTx->delete();
                    FinanceAuditLog::log(
                        actionType: $category->type.'_pnl_sync_removed',
                        module: $category->type === 'income' ? 'income' : 'expenses',
                        recordId: $old['id'] ?? null,
                        recordType: FinanceTransaction::class,
                        oldValue: $old,
                        reason: $reason ?: "Cleared P&L sync adjustment for '{$category->name}' (matches source transactions)"
                    );
                }

                return;
            }

            if ($syncTx) {
                $old = $syncTx->toArray();
                $syncTx->update([
                    'amount' => $delta,
                    'source' => $delta < 0 ? 'pnl_reversal' : 'pnl_adjustment',
                    'description' => "P&L Adjustment: {$category->name}",
                    'notes' => $reason ?: 'Synchronized from Profit & Loss Statement',
                ]);
                FinanceAuditLog::log(
                    actionType: $category->type.'_pnl_adjusted',
                    module: $category->type === 'income' ? 'income' : 'expenses',
                    recordId: $syncTx->id,
                    recordType: FinanceTransaction::class,
                    oldValue: $old,
                    newValue: $syncTx->fresh()->toArray(),
                    reason: $reason ?: "P&L adjustment updated for '{$category->name}'"
                );
            } else {
                $created = FinanceTransaction::create([
                    'category_id' => $category->id,
                    'type' => $category->type,
                    'transaction_date' => $txDateStr,
                    'amount' => $delta,
                    'description' => "P&L Adjustment: {$category->name}",
                    'reference_number' => $syncRef,
                    'accounting_month' => $accountingMonth,
                    'source' => $delta < 0 ? 'pnl_reversal' : 'pnl_adjustment',
                    'notes' => $reason ?: 'Synchronized from Profit & Loss Statement',
                    'created_by' => auth()->id(),
                ]);
                FinanceAuditLog::log(
                    actionType: $category->type.'_pnl_adjusted',
                    module: $category->type === 'income' ? 'income' : 'expenses',
                    recordId: $created->id,
                    recordType: FinanceTransaction::class,
                    newValue: $created->toArray(),
                    reason: $reason ?: "P&L adjustment recorded for '{$category->name}'"
                );
            }

            return;
        }

        // Reopened period: preserve prior historical records untouched; append an audited adjustment or reversal entry.
        $currentAllSum = $this->sumCategoryTransactions($category->id, $statement->year, $statement->month);
        $delta = round($targetAmount - $currentAllSum, 2);

        if (abs($delta) < 0.01) {
            return;
        }

        $isReversal = $delta < 0;
        $adjRef = sprintf('PNL-REV-%d-%d-%s', $statement->id, $category->id, now()->format('His'));

        $entry = FinanceTransaction::create([
            'category_id' => $category->id,
            'type' => $category->type,
            'transaction_date' => $txDateStr,
            'amount' => $delta,
            'description' => ($isReversal ? 'P&L Reversal Entry: ' : 'P&L Audited Adjustment: ').$category->name,
            'reference_number' => $adjRef,
            'accounting_month' => $accountingMonth,
            'source' => $isReversal ? 'pnl_reversal' : 'pnl_adjustment',
            'notes' => $reason ?: 'Audited adjustment after reopening accounting period',
            'created_by' => auth()->id(),
        ]);

        FinanceAuditLog::log(
            actionType: $isReversal ? $category->type.'_reversal_recorded' : $category->type.'_pnl_adjusted',
            module: $category->type === 'income' ? 'income' : 'expenses',
            recordId: $entry->id,
            recordType: FinanceTransaction::class,
            newValue: $entry->toArray(),
            reason: $reason ?: "Audited adjustment entry for '{$category->name}' in reopened period"
        );
    }

    /**
     * Synchronize linked Payroll expense line when a draft P&L statement exists for the month.
     */
    public function syncPayrollForPeriod(int $year, int $month): void
    {
        $statement = MonthlyPlStatement::where('year', $year)
            ->where('month', $month)
            ->where('status', 'draft')
            ->first();

        if (! $statement || $statement->isLocked()) {
            return;
        }

        $periodDate = Carbon::createFromDate($year, $month, 1)->toDateString();
        $payroll = Payroll::whereDate('payroll_month', $periodDate)->first();
        if (! $payroll) {
            return;
        }

        $this->ensureCategoriesSynchronized($statement);

        foreach ($statement->lines as $line) {
            if ($line->section === 'expense' && ($line->is_linked || $line->label === 'Salary')) {
                $line->update([
                    'is_linked' => true,
                    'link_source' => 'Monthly Payroll #'.$payroll->id,
                    'amount' => (float) $payroll->total_company_cost,
                ]);
            }
        }

        $this->recalculateStatementAndTax($statement, createTaxIfMissing: false, allowConfirmedTaxUpdate: false);
    }

    /**
     * Lock/finalize an accounting period and its monthly P&L statement.
     */
    public function lockStatement(MonthlyPlStatement $statement, int $userId, string $reason = 'Statement finalized and period locked by Super Admin'): void
    {
        DB::transaction(function () use ($statement, $userId, $reason) {
            $lockedStatement = MonthlyPlStatement::whereKey($statement->id)->lockForUpdate()->first();
            if (! $lockedStatement || $lockedStatement->status === 'finalized') {
                return;
            }

            $lockedStatement->update([
                'status' => 'finalized',
                'finalized_by' => $userId,
                'finalized_at' => now(),
            ]);

            $periodKey = sprintf('%04d-%02d', $lockedStatement->year, $lockedStatement->month);
            AccountingPeriod::updateOrCreate(
                ['period_key' => $periodKey],
                [
                    'year' => $lockedStatement->year,
                    'month' => $lockedStatement->month,
                    'is_locked' => true,
                    'locked_at' => now(),
                    'locked_by' => $userId,
                ]
            );

            PlAuditLog::create([
                'statement_id' => $lockedStatement->id,
                'action' => 'locked',
                'old_value' => 'unlocked',
                'new_value' => 'locked',
                'reason' => $reason,
                'user_id' => $userId,
                'ip_address' => request()?->ip(),
            ]);

            FinanceAuditLog::log(
                actionType: 'period_locked',
                module: 'pl_statement',
                recordId: $lockedStatement->id,
                recordType: MonthlyPlStatement::class,
                newValue: ['status' => 'finalized', 'year' => $lockedStatement->year, 'month' => $lockedStatement->month],
                reason: $reason
            );
        });
    }

    /**
     * Reopen a locked accounting period with mandatory audit reason.
     */
    public function reopenStatement(MonthlyPlStatement $statement, int $userId, string $reason): void
    {
        $cleanReason = trim($reason);

        DB::transaction(function () use ($statement, $userId, $cleanReason) {
            $lockedStatement = MonthlyPlStatement::whereKey($statement->id)->lockForUpdate()->first();
            if (! $lockedStatement) {
                return;
            }

            $periodKey = sprintf('%04d-%02d', $lockedStatement->year, $lockedStatement->month);
            $period = AccountingPeriod::where('period_key', $periodKey)->lockForUpdate()->first();

            $wasLocked = $lockedStatement->status === 'finalized' || (bool) ($period?->is_locked);
            if (! $wasLocked) {
                return;
            }

            $lockedStatement->update([
                'status' => 'draft',
                'reopened_by' => $userId,
                'reopened_at' => now(),
                'reopen_reason' => $cleanReason,
            ]);

            if ($period) {
                $period->update([
                    'is_locked' => false,
                    'reopened_at' => now(),
                    'reopened_by' => $userId,
                    'reopen_reason' => $cleanReason,
                ]);
            }

            PlAuditLog::create([
                'statement_id' => $lockedStatement->id,
                'action' => 'reopened',
                'old_value' => 'locked',
                'new_value' => 'unlocked',
                'reason' => $cleanReason,
                'user_id' => $userId,
                'ip_address' => request()?->ip(),
            ]);

            FinanceAuditLog::log(
                actionType: 'period_reopened',
                module: 'pl_statement',
                recordId: $lockedStatement->id,
                recordType: MonthlyPlStatement::class,
                oldValue: ['status' => 'finalized', 'year' => $lockedStatement->year, 'month' => $lockedStatement->month],
                newValue: ['status' => 'draft', 'year' => $lockedStatement->year, 'month' => $lockedStatement->month],
                reason: $cleanReason
            );
        });
    }

    /**
     * Ensure active finance categories exist on a draft P&L statement.
     */
    public function ensureCategoriesSynchronized(MonthlyPlStatement $statement): void
    {
        if ($statement->status !== 'draft') {
            return;
        }

        $changed = false;

        $activeCurrency = $this->settings->getCurrencyCode();
        if ($statement->currency_code !== $activeCurrency) {
            $statement->currency_code = $activeCurrency;
            $changed = true;
        }

        $activeTaxRate = $this->resolveTaxRate(Carbon::createFromDate($statement->year, $statement->month, 1));
        if ((float) $statement->tax_rate_percent !== $activeTaxRate) {
            $statement->tax_rate_percent = $activeTaxRate;
            $changed = true;
        }

        $categories = FinanceCategory::all();

        $existingLines = $statement->lines()->get(['section', 'label', 'sort_order']);
        $existingLineKeys = [];
        $maxSortBySection = ['income' => 0, 'expense' => 0];

        foreach ($existingLines as $line) {
            $existingLineKeys[$line->section.'|'.$line->label] = true;
            $maxSortBySection[$line->section] = max($maxSortBySection[$line->section] ?? 0, (int) $line->sort_order);
        }

        foreach ($categories as $cat) {
            $lineKey = $cat->type.'|'.$cat->name;

            if (! isset($existingLineKeys[$lineKey])) {
                $amount = 0.00;
                $isLinked = false;
                $linkSource = null;

                if ($this->isSalaryCategory($cat)) {
                    $periodDate = Carbon::createFromDate($statement->year, $statement->month, 1)->format('Y-m-d');
                    $payroll = Payroll::whereDate('payroll_month', $periodDate)->first();
                    if ($payroll) {
                        $amount = (float) $payroll->total_company_cost;
                        $isLinked = true;
                        $linkSource = 'Monthly Payroll #'.$payroll->id;
                    }
                } else {
                    $amount = $this->sumCategoryTransactions($cat->id, $statement->year, $statement->month);
                }

                $nextSort = ((int) ($maxSortBySection[$cat->type] ?? 0)) + 1;
                $maxSortBySection[$cat->type] = $nextSort;
                $existingLineKeys[$lineKey] = true;

                MonthlyPlLine::create([
                    'statement_id' => $statement->id,
                    'section' => $cat->type,
                    'label' => $cat->name,
                    'is_standard' => true,
                    'is_linked' => $isLinked,
                    'link_source' => $linkSource,
                    'amount' => $amount,
                    'sort_order' => $nextSort,
                ]);

                $changed = true;
            }
        }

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
            $statement->save();
            $this->recalculateStatementTotals($statement);
            $statement->refresh();
        }
    }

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

                if ($this->isSalaryCategory($category)) {
                    $periodDate = Carbon::createFromDate($statement->year, $statement->month, 1)->format('Y-m-d');
                    $payroll = Payroll::whereDate('payroll_month', $periodDate)->first();
                    if ($payroll) {
                        $amount = (float) $payroll->total_company_cost;
                        $isLinked = true;
                        $linkSource = 'Monthly Payroll #'.$payroll->id;
                    }
                } else {
                    $amount = $this->sumCategoryTransactions($category->id, $statement->year, $statement->month);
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

    public function syncCategoryUpdated(FinanceCategory $category, string $oldName): void
    {
        $statements = MonthlyPlStatement::where('status', 'draft')->get();

        foreach ($statements as $statement) {
            $lines = $statement->lines()
                ->where('label', $oldName)
                ->get();

            foreach ($lines as $line) {
                $amount = $this->sumCategoryTransactions($category->id, $statement->year, $statement->month);

                $line->update([
                    'label' => $category->name,
                    'section' => $category->type,
                    'amount' => $line->is_linked ? $line->amount : $amount,
                ]);
            }

            $this->recalculateStatementTotals($statement);
        }
    }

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
     * Compute YTD performance following the April-March financial year.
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

        $ytdIncome = 0.0;
        $ytdExpenses = 0.0;
        $ytdNetProfit = 0.0;
        $ytdTax = 0.0;
        $ytdEarnings = 0.0;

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

        $roundedIncome = round($ytdIncome, 2);
        $roundedExpenses = round($ytdExpenses, 2);
        $roundedNetProfit = round($ytdNetProfit, 2);
        $roundedTax = round($ytdTax, 2);
        $roundedEarnings = round($ytdEarnings, 2);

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
            'ytd_income' => $roundedIncome,
            'ytd_expenses' => $roundedExpenses,
            'ytd_net_profit' => $roundedNetProfit,
            'ytd_tax' => $roundedTax,
            'ytd_net_earnings' => $roundedEarnings,
            'ytd_operating_margin_percent' => $this->calculateMarginPercent($roundedNetProfit, $roundedIncome),
            'ytd_net_profit_margin_percent' => $this->calculateMarginPercent($roundedEarnings, $roundedIncome),
            'income_breakdown' => $incomeBreakdown,
            'expense_breakdown' => $expenseBreakdown,
        ];
    }

    /**
     * Compute monthly P&L figures for the 6-month trend without mutating non-existent statements.
     *
     * @return array{label: string, income: float, expenses: float, net_profit: float}
     */
    public function getTrendMetricsForMonth(Carbon $monthDate): array
    {
        $statement = MonthlyPlStatement::where('year', $monthDate->year)
            ->where('month', $monthDate->month)
            ->first();

        if ($statement) {
            return [
                'label' => $monthDate->format('M Y'),
                'income' => (float) $statement->total_income,
                'expenses' => (float) $statement->total_expenses,
                'net_profit' => (float) $statement->net_profit,
            ];
        }

        $income = (float) FinanceTransaction::where('type', 'income')
            ->whereYear('accounting_month', $monthDate->year)
            ->whereMonth('accounting_month', $monthDate->month)
            ->sum('amount');

        $payroll = Payroll::whereDate('payroll_month', $monthDate->copy()->startOfMonth()->toDateString())->first();
        $salaryExpense = $payroll ? (float) $payroll->total_company_cost : 0.0;
        $otherExpenses = (float) FinanceTransaction::where('type', 'expense')
            ->whereYear('accounting_month', $monthDate->year)
            ->whereMonth('accounting_month', $monthDate->month)
            ->sum('amount');

        $expenses = round($salaryExpense + $otherExpenses, 2);

        return [
            'label' => $monthDate->format('M Y'),
            'income' => round($income, 2),
            'expenses' => $expenses,
            'net_profit' => round($income - $expenses, 2),
        ];
    }

    /**
     * Create a validated Income or Expense transaction in an open period and synchronize P&L & Tax.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTransaction(string $type, array $data, int $userId): FinanceTransaction
    {
        $accountingDate = Carbon::parse($data['transaction_date'])->startOfMonth();
        $accountingMonth = $accountingDate->toDateString();

        if ($this->isPeriodLocked($accountingDate->year, $accountingDate->month)) {
            throw new \DomainException("Accounting period {$accountingDate->format('Y-m')} is locked/finalized. Reopen the P&L period before recording transactions.");
        }

        return DB::transaction(function () use ($type, $data, $accountingDate, $accountingMonth, $userId) {
            $categoryId = (int) $data['category_id'];
            $categorySumBefore = $this->sumCategoryTransactions($categoryId, $accountingDate->year, $accountingDate->month);

            $tx = FinanceTransaction::create([
                'category_id' => $categoryId,
                'type' => $type,
                'transaction_date' => $data['transaction_date'],
                'amount' => $data['amount'],
                'description' => $data['description'],
                'reference_number' => $data['reference_number'] ?? null,
                'accounting_month' => $accountingMonth,
                'source' => $data['source'] ?? 'manual',
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $module = $type === 'income' ? 'income' : 'expenses';
            FinanceAuditLog::log(
                actionType: $type.'_recorded',
                module: $module,
                recordId: $tx->id,
                recordType: FinanceTransaction::class,
                newValue: $tx->toArray(),
                reason: ucfirst($type).' transaction added'
            );

            $this->syncTransactionCreated($tx, $categorySumBefore);

            return $tx;
        });
    }

    /**
     * Update an Income or Expense transaction in open periods and synchronize affected P&L & Tax records.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateTransaction(FinanceTransaction $transaction, array $data): FinanceTransaction
    {
        $oldDate = Carbon::parse($transaction->accounting_month ?? $transaction->transaction_date);
        $newDate = Carbon::parse($data['transaction_date'])->startOfMonth();

        if ($this->isPeriodLocked($oldDate->year, $oldDate->month)) {
            throw new \DomainException("Accounting period {$oldDate->format('Y-m')} is locked/finalized. Reopen the P&L period before editing transactions.");
        }

        if ($this->isPeriodLocked($newDate->year, $newDate->month)) {
            throw new \DomainException("Target accounting period {$newDate->format('Y-m')} is locked/finalized. Reopen the P&L period before moving transactions into it.");
        }

        return DB::transaction(function () use ($transaction, $data, $oldDate, $newDate) {
            $oldValues = $transaction->toArray();
            $oldCategoryId = (int) $transaction->category_id;
            $newCategoryId = (int) $data['category_id'];

            $oldCategorySumBefore = $this->sumCategoryTransactions($oldCategoryId, $oldDate->year, $oldDate->month);
            $newCategorySumBefore = $this->sumCategoryTransactions($newCategoryId, $newDate->year, $newDate->month);

            $transaction->update([
                'category_id' => $newCategoryId,
                'transaction_date' => $data['transaction_date'],
                'amount' => $data['amount'],
                'description' => $data['description'],
                'reference_number' => $data['reference_number'] ?? null,
                'accounting_month' => $newDate->toDateString(),
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $transaction->notes,
            ]);

            $module = $transaction->type === 'income' ? 'income' : 'expenses';
            FinanceAuditLog::log(
                actionType: $transaction->type.'_updated',
                module: $module,
                recordId: $transaction->id,
                recordType: FinanceTransaction::class,
                oldValue: $oldValues,
                newValue: $transaction->fresh()->toArray(),
                reason: $data['audit_reason'] ?? ucfirst($transaction->type).' transaction updated'
            );

            $this->syncTransactionUpdated(
                $transaction->fresh(),
                $oldCategoryId,
                $oldDate->year,
                $oldDate->month,
                $oldCategorySumBefore,
                $newCategorySumBefore
            );

            return $transaction->fresh();
        });
    }

    /**
     * Delete an Income or Expense transaction in an open period and synchronize P&L & Tax.
     */
    public function deleteTransaction(FinanceTransaction $transaction, ?string $reason = null): void
    {
        $date = Carbon::parse($transaction->accounting_month ?? $transaction->transaction_date);

        if ($this->isPeriodLocked($date->year, $date->month)) {
            throw new \DomainException("Accounting period {$date->format('Y-m')} is locked/finalized. Reopen the P&L period before deleting transactions.");
        }

        DB::transaction(function () use ($transaction, $date, $reason) {
            $oldValues = $transaction->toArray();
            $categoryId = (int) $transaction->category_id;
            $type = $transaction->type;
            $categorySumBefore = $this->sumCategoryTransactions($categoryId, $date->year, $date->month);

            $module = $type === 'income' ? 'income' : 'expenses';
            FinanceAuditLog::log(
                actionType: $type.'_deleted',
                module: $module,
                recordId: $transaction->id,
                recordType: FinanceTransaction::class,
                oldValue: $oldValues,
                reason: $reason ?? ucfirst($type).' transaction deleted by Super Admin'
            );

            $transaction->delete();

            $this->syncTransactionDeleted($categoryId, $date->year, $date->month, $categorySumBefore);
        });
    }

    protected function sumCategoryTransactions(int $categoryId, int $year, int $month): float
    {
        return (float) FinanceTransaction::where('category_id', $categoryId)
            ->whereYear('accounting_month', $year)
            ->whereMonth('accounting_month', $month)
            ->sum('amount');
    }

    protected function isSalaryCategory(FinanceCategory $category): bool
    {
        return in_array($category->code, ['EXP-SAL', 'EXP-SALARY'], true)
            || str_contains(strtolower($category->name), 'salary');
    }

    protected function resolveNetTaxAdjustments(TaxAssessment $assessment, bool $preferRowsOverColumn = false): float
    {
        if ($preferRowsOverColumn || $assessment->adjustments->isNotEmpty()) {
            $additions = (float) $assessment->adjustments->where('type', 'addition')->sum('amount');
            $deductions = (float) $assessment->adjustments->where('type', 'deduction')->sum('amount');

            return round($additions - $deductions, 2);
        }

        return (float) $assessment->net_tax_adjustments;
    }

    protected function resolveTotalTaxPaid(TaxAssessment $assessment): float
    {
        if ($assessment->payments->isNotEmpty()) {
            return round((float) $assessment->payments->sum('amount'), 2);
        }

        return (float) $assessment->tax_payments;
    }
}
