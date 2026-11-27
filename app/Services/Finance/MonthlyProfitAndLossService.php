<?php

namespace App\Services\Finance;

use App\Models\Finance\FinanceCategory;
use App\Models\Finance\MonthlyPlStatement;

class MonthlyProfitAndLossService
{
    public function __construct(
        protected FinanceSynchronizationService $syncService
    ) {}

    /**
     * Retrieve or initialize a monthly P&L statement.
     */
    public function getOrInitializeStatement(int $year, int $month): MonthlyPlStatement
    {
        return $this->syncService->getOrInitializeStatement($year, $month);
    }

    /**
     * Initialize statement with standard categories and synchronized transactions/payroll.
     */
    public function initializeStatement(int $year, int $month): MonthlyPlStatement
    {
        return $this->syncService->initializeStatement($year, $month);
    }

    /**
     * Recalculate totals for a monthly statement.
     */
    public function recalculateStatementTotals(MonthlyPlStatement $statement): void
    {
        $this->syncService->recalculateStatementTotals($statement);
    }

    /**
     * Lock/Finalize a statement period.
     */
    public function lockStatement(MonthlyPlStatement $statement, int $userId): void
    {
        $this->syncService->lockStatement($statement, $userId);
    }

    /**
     * Reopen a locked statement with mandatory reason.
     */
    public function reopenStatement(MonthlyPlStatement $statement, int $userId, string $reason): void
    {
        $this->syncService->reopenStatement($statement, $userId, $reason);
    }

    /**
     * Ensure all current active finance categories are synchronized into a draft P&L statement.
     */
    public function ensureCategoriesSynchronized(MonthlyPlStatement $statement): void
    {
        $this->syncService->ensureCategoriesSynchronized($statement);
    }

    /**
     * Synchronize newly added category across all open/draft P&L statements.
     */
    public function syncCategoryCreated(FinanceCategory $category): void
    {
        $this->syncService->syncCategoryCreated($category);
    }

    /**
     * Synchronize updated category across all open/draft P&L statements.
     */
    public function syncCategoryUpdated(FinanceCategory $category, string $oldName): void
    {
        $this->syncService->syncCategoryUpdated($category, $oldName);
    }

    /**
     * Synchronize deleted category across all open/draft P&L statements.
     */
    public function syncCategoryDeleted(FinanceCategory $category): void
    {
        $this->syncService->syncCategoryDeleted($category);
    }

    /**
     * Compute YTD financial performance up to given month according to Sri Lankan FY (April - March).
     */
    public function getYtdSummary(int $year, int $month): array
    {
        return $this->syncService->getYtdSummary($year, $month);
    }
}
