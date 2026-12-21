<?php

namespace App\Services\Finance;

use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxExpenseReview;
use App\Models\Finance\TaxFixedAsset;
use App\Models\Finance\TaxInstalment;
use App\Models\Finance\TaxLossCarryforward;
use App\Models\Finance\TaxPayment;
use App\Models\Finance\TaxRevenueReview;
use App\Models\Finance\TaxReviewChecklist;
use App\Models\Finance\TaxServiceExportContract;
use App\Models\Finance\TaxStatutoryParameter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TaxReviewService
{
    public function __construct(
        protected AnnualTaxService $annualTaxService
    ) {}

    public function hasReviewTables(): bool
    {
        return Schema::hasTable('tax_revenue_reviews')
            && Schema::hasColumn('tax_revenue_reviews', 'tax_year')
            && Schema::hasTable('tax_fixed_assets')
            && Schema::hasTable('tax_loss_carryforwards')
            && Schema::hasColumn('tax_loss_carryforwards', 'tax_year')
            && Schema::hasTable('tax_service_export_contracts')
            && Schema::hasColumn('tax_service_export_contracts', 'tax_year')
            && Schema::hasTable('tax_review_checklists')
            && Schema::hasColumn('tax_review_checklists', 'tax_year');
    }

    public function hasPhase1Tables(): bool
    {
        return Schema::hasTable('tax_expense_reviews')
            && Schema::hasTable('tax_statutory_parameters')
            && Schema::hasColumn('tax_statutory_parameters', 'tax_year');
    }

    /**
     * Ensure default IRD statutory parameters exist for a Year of Assessment (editable by year).
     *
     * @return Collection<int, TaxStatutoryParameter>
     */
    public function ensureStatutoryParameters(string $taxYear): Collection
    {
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];

        if (! Schema::hasTable('tax_statutory_parameters')) {
            return collect();
        }

        foreach (TaxStatutoryParameter::defaultDefinitionsForYear($shortYear) as $def) {
            TaxStatutoryParameter::firstOrCreate(
                ['tax_year' => $shortYear, 'param_key' => $def['param_key']],
                $def
            );
        }

        return TaxStatutoryParameter::where('tax_year', $shortYear)
            ->orderBy('tax_type')
            ->orderBy('id')
            ->get();
    }

    public function isAssessmentLocked(?TaxAssessment $assessment): bool
    {
        if (! $assessment) {
            return false;
        }

        return in_array($assessment->status, ['confirmed', 'paid'], true);
    }

    /**
     * Ensure all Section 8 required records checklist items exist for a Year of Assessment.
     *
     * @return Collection<int, TaxReviewChecklist>
     */
    public function ensureSection8Checklist(string $taxYear): Collection
    {
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];

        if (! Schema::hasTable('tax_review_checklists')) {
            return collect();
        }

        foreach (TaxReviewChecklist::SECTION_8_ITEMS as $key => $title) {
            TaxReviewChecklist::firstOrCreate(
                ['tax_year' => $shortYear, 'item_key' => $key],
                [
                    'title' => $title,
                    'section_ref' => 'Section 8',
                    'status' => 'pending',
                ]
            );
        }

        return TaxReviewChecklist::where('tax_year', $shortYear)
            ->orderBy('id')
            ->get();
    }

    /**
     * Build the complete Tax Review summary, schedules, and Section 7 formal reconciliation.
     *
     * @return array<string, mixed>
     */
    public function buildReviewWorkspace(string $taxYear, ?TaxAssessment $assessment = null): array
    {
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];
        $fullYear = $range['label_full'];

        $tablesReady = $this->hasReviewTables();
        $phase1Ready = $this->hasPhase1Tables();

        $revenueReviews = $tablesReady
            ? TaxRevenueReview::where('tax_year', $shortYear)->orderBy('id')->get()
            : collect();

        $expenseReviews = ($phase1Ready && $assessment)
            ? TaxExpenseReview::where('assessment_id', $assessment->id)->orderBy('id')->get()
            : collect();

        $statutoryParameters = $phase1Ready
            ? $this->ensureStatutoryParameters($shortYear)
            : collect();

        $fixedAssets = ($tablesReady && $assessment)
            ? TaxFixedAsset::where('assessment_id', $assessment->id)->orderBy('purchase_date')->orderBy('id')->get()
            : collect();

        $losses = $tablesReady
            ? TaxLossCarryforward::where('tax_year', $shortYear)->orderBy('origin_tax_year')->orderBy('id')->get()
            : collect();

        $exportContracts = $tablesReady
            ? TaxServiceExportContract::where('tax_year', $shortYear)->orderBy('id')->get()
            : collect();

        $checklist = $tablesReady
            ? $this->ensureSection8Checklist($shortYear)
            : collect();

        // Credits & Payments Register
        $instalmentIds = TaxInstalment::where(function ($q) use ($shortYear, $fullYear) {
            $q->where('tax_year', $shortYear)->orWhere('tax_year', $fullYear);
        })->pluck('id');

        $payments = TaxPayment::query()
            ->where(function ($q) use ($assessment, $instalmentIds) {
                $q->when($assessment, fn ($sub) => $sub->where('assessment_id', $assessment->id))
                    ->when($instalmentIds->isNotEmpty(), fn ($sub) => $sub->orWhereIn('instalment_id', $instalmentIds));
            })
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get()
            ->unique('id')
            ->values();

        // 1. Project-by-Project Revenue Review Totals
        $revenueSummary = [
            'count' => $revenueReviews->count(),
            'total_contract_value' => round((float) $revenueReviews->sum('contract_value'), 2),
            'total_invoiced' => round((float) $revenueReviews->sum('amount_invoiced'), 2),
            'total_received' => round((float) $revenueReviews->sum('amount_received'), 2),
            'total_outstanding' => round((float) $revenueReviews->sum('amount_outstanding'), 2),
            'total_accounting_revenue' => round((float) $revenueReviews->sum('accounting_revenue_recognised'), 2),
            'total_taxable_income' => round((float) $revenueReviews->sum('taxable_income_recognised'), 2),
            'timing_adjustment' => round(
                (float) $revenueReviews->sum('taxable_income_recognised') - (float) $revenueReviews->sum('accounting_revenue_recognised'),
                2
            ),
            'by_category' => collect(TaxRevenueReview::CATEGORIES)->mapWithKeys(function ($label, $key) use ($revenueReviews) {
                $rows = $revenueReviews->where('category', $key);

                return [$key => [
                    'label' => $label,
                    'count' => $rows->count(),
                    'invoiced' => round((float) $rows->sum('amount_invoiced'), 2),
                    'outstanding' => round((float) $rows->sum('amount_outstanding'), 2),
                    'accounting_revenue' => round((float) $rows->sum('accounting_revenue_recognised'), 2),
                    'taxable_income' => round((float) $rows->sum('taxable_income_recognised'), 2),
                ]];
            })->all(),
        ];

        // 2. Fixed Asset Register, Capital Allowances & Disposal Balancing Adjustments
        $disposalRows = $fixedAssets->mapWithKeys(function (TaxFixedAsset $asset) use ($range) {
            return [$asset->id => $asset->computeDisposalBalancing($range['start_date'], $range['end_date'])];
        });

        $totalBalancingCharges = round((float) $disposalRows->sum('balancing_charge'), 2);
        $totalBalancingAllowances = round((float) $disposalRows->sum('balancing_allowance'), 2);

        $assetSummary = [
            'count' => $fixedAssets->count(),
            'total_cost' => round((float) $fixedAssets->sum('cost'), 2),
            'total_book_depreciation' => round((float) $fixedAssets->sum('accounting_depreciation'), 2),
            'total_prior_allowances' => round((float) $fixedAssets->sum('prior_tax_allowances'), 2),
            'total_claimed_allowances' => round((float) $fixedAssets->sum('current_year_allowance'), 2),
            'total_balancing_charges' => $totalBalancingCharges,
            'total_balancing_allowances' => $totalBalancingAllowances,
            'disposals' => $disposalRows,
        ];

        $expenseSummary = [
            'count' => $expenseReviews->count(),
            'accounting_total' => round((float) $expenseReviews->sum('allowable_amount') + (float) $expenseReviews->sum('disallowed_amount'), 2),
            'deductible_total' => round((float) $expenseReviews->sum('allowable_amount'), 2),
            'disallowed_total' => round((float) $expenseReviews->sum('disallowed_amount'), 2),
            'extra_allowable_total' => round((float) $expenseReviews->sum(fn (TaxExpenseReview $e) => $e->extra_allowable_deduction), 2),
        ];

        // 3. Carried-Forward Losses (Section 19: 6-year limit + reduced-rate ring-fencing)
        $evaluatedLosses = $losses->map(function (TaxLossCarryforward $loss) use ($shortYear) {
            $withinSixYears = TaxLossCarryforward::isWithinSixYearLimit($loss->origin_tax_year, $shortYear);
            $remaining = $loss->remaining_balance;
            $eligibleClaim = $withinSixYears ? min($remaining, (float) $loss->claimed_this_year) : 0.00;

            return [
                'model' => $loss,
                'within_six_years' => $withinSixYears,
                'remaining_balance' => $remaining,
                'eligible_claim' => round($eligibleClaim, 2),
                'is_expired' => ! $withinSixYears,
            ];
        });

        $standardLossClaimed = round((float) $evaluatedLosses
            ->filter(fn ($row) => $row['within_six_years'] && $row['model']->rate_category === 'standard_30')
            ->sum('eligible_claim'), 2);

        $reduced15LossClaimed = round((float) $evaluatedLosses
            ->filter(fn ($row) => $row['within_six_years'] && $row['model']->rate_category === 'reduced_15')
            ->sum('eligible_claim'), 2);

        $lossSummary = [
            'rows' => $evaluatedLosses,
            'total_original' => round((float) $losses->sum('original_loss_amount'), 2),
            'total_remaining' => round((float) $evaluatedLosses->sum('remaining_balance'), 2),
            'standard_loss_claimed' => $standardLossClaimed,
            'reduced_15_loss_claimed' => $reduced15LossClaimed,
            'total_eligible_claimed' => round($standardLossClaimed + $reduced15LossClaimed, 2),
            'expired_count' => $evaluatedLosses->where('is_expired', true)->count(),
        ];

        // 4. 15% Service-Export Test (Section 6F)
        $eligibleExports = $exportContracts->where('is_eligible_15_percent', true);
        $ineligibleExports = $exportContracts->where('is_eligible_15_percent', false);

        $exportSummary = [
            'count' => $exportContracts->count(),
            'eligible_count' => $eligibleExports->count(),
            'ineligible_count' => $ineligibleExports->count(),
            'qualifying_gross_lkr' => round((float) $eligibleExports->sum('lkr_gross_income'), 2),
            'qualifying_expenses_lkr' => round((float) $eligibleExports->sum('allocated_expenses'), 2),
            'qualifying_net_profit' => round((float) $eligibleExports->sum(fn ($c) => max(0.0, (float) $c->net_export_profit)), 2),
            'ineligible_net_profit' => round((float) $ineligibleExports->sum(fn ($c) => max(0.0, (float) $c->net_export_profit)), 2),
        ];

        // 5. Tax Credits & Payments Register
        $cashPayments = round((float) $payments->sum('amount'), 2);
        $whtAitCredits = round((float) $payments->sum('wht_ait_credit'), 2);
        $manualCredits = round((float) ($assessment?->tax_credits ?? 0.00), 2);
        $totalCreditsAndPayments = round($cashPayments + $whtAitCredits + $manualCredits, 2);

        $creditsSummary = [
            'payments' => $payments,
            'cash_payments' => $cashPayments,
            'wht_ait_credits' => $whtAitCredits,
            'manual_credits' => $manualCredits,
            'total_credits_and_payments' => $totalCreditsAndPayments,
        ];

        // 6. Section 7 Formal Reconciliation
        $reconciliation = $this->buildSection7Reconciliation(
            $shortYear,
            $assessment,
            $revenueSummary,
            $assetSummary,
            $lossSummary,
            $exportSummary,
            $creditsSummary,
            $expenseSummary
        );

        // 7. Amendment Act No. 11 of 2026 Instalment Impact
        $act11Schedule = $this->calculateAct11InstalmentSchedule($shortYear, $reconciliation['gross_income_tax']);

        return [
            'tables_ready' => $tablesReady,
            'phase1_ready' => $phase1Ready,
            'tax_year' => $shortYear,
            'range' => $range,
            'revenue_reviews' => $revenueReviews,
            'revenue_summary' => $revenueSummary,
            'expense_reviews' => $expenseReviews,
            'expense_summary' => $expenseSummary,
            'statutory_parameters' => $statutoryParameters,
            'fixed_assets' => $fixedAssets,
            'asset_summary' => $assetSummary,
            'loss_summary' => $lossSummary,
            'export_contracts' => $exportContracts,
            'export_summary' => $exportSummary,
            'credits_summary' => $creditsSummary,
            'checklist' => $checklist,
            'reconciliation' => $reconciliation,
            'act11_schedule' => $act11Schedule,
        ];
    }

    /**
     * Section 7 Formal Tax Reconciliation from Accounting Profit to Net Tax Payable / Refundable.
     *
     * @return array<string, mixed>
     */
    public function buildSection7Reconciliation(
        string $taxYear,
        ?TaxAssessment $assessment,
        array $revenueSummary,
        array $assetSummary,
        array $lossSummary,
        array $exportSummary,
        array $creditsSummary,
        array $expenseSummary = []
    ): array {
        $accountingProfit = (float) ($assessment?->accounting_profit_before_tax
            ?? $this->annualTaxService->getAnnualAccountingResults($taxYear)['accounting_profit_before_tax']);

        $assessment?->loadMissing('adjustments');
        $rowAdditions = (float) ($assessment?->adjustments->where('type', 'addition')->sum('amount') ?? 0.00);
        $rowDeductions = (float) ($assessment?->adjustments->where('type', 'deduction')->sum('amount') ?? 0.00);

        $manualNonDeductible = (float) ($assessment?->non_deductible_expenses ?? 0.00);
        $bookDepreciationAddBack = (float) ($assetSummary['total_book_depreciation'] ?? 0.00);
        $expenseDisallowed = (float) ($expenseSummary['disallowed_total'] ?? 0.00);
        $balancingCharges = (float) ($assetSummary['total_balancing_charges'] ?? 0.00);
        $nonDeductibleTotal = round($manualNonDeductible + $rowAdditions + $bookDepreciationAddBack + $expenseDisallowed + $balancingCharges, 2);

        $manualAllowable = (float) ($assessment?->allowable_expenses ?? 0.00);
        $exemptIncome = (float) ($assessment?->exempt_income ?? 0.00);
        $extraAllowableExpenses = (float) ($expenseSummary['extra_allowable_total'] ?? 0.00);
        $allowableDeductionsTotal = round($manualAllowable + $rowDeductions + $exemptIncome + $extraAllowableExpenses, 2);

        // Prefer Fixed Asset Register Section 16 total (including disposal balancing allowances) when assets exist
        $balancingAllowances = (float) ($assetSummary['total_balancing_allowances'] ?? 0.00);
        $capitalAllowances = ($assetSummary['count'] ?? 0) > 0
            ? round((float) $assetSummary['total_claimed_allowances'] + $balancingAllowances, 2)
            : (float) ($assessment?->capital_allowances ?? 0.00);

        $revenueTimingAdjustment = (float) ($revenueSummary['timing_adjustment'] ?? 0.00);

        $profitBeforeLosses = round(
            $accountingProfit
            + $nonDeductibleTotal
            - $allowableDeductionsTotal
            - $capitalAllowances
            + $revenueTimingAdjustment,
            2
        );

        // Prefer Loss Carryforward Schedule when rows exist; otherwise fall back to assessment field
        $hasLossRows = isset($lossSummary['rows']) && $lossSummary['rows']->count() > 0;
        $standardLossClaim = $hasLossRows
            ? (float) $lossSummary['standard_loss_claimed']
            : (float) ($assessment?->loss_relief_applied ?? 0.00);
        $reduced15LossClaim = $hasLossRows
            ? (float) $lossSummary['reduced_15_loss_claimed']
            : 0.00;

        // Qualifying 15% Service-Export Income vs Standard 30% Income
        $hasExportRows = ($exportSummary['count'] ?? 0) > 0;
        $qualifyingExportCap = $hasExportRows
            ? (float) $exportSummary['qualifying_net_profit']
            : (float) ($assessment?->concessionary_income ?? 0.00);

        $positiveProfit = max(0.00, $profitBeforeLosses);
        $export15BeforeLoss = min($positiveProfit, max(0.00, $qualifyingExportCap));
        $standard30BeforeLoss = max(0.00, round($positiveProfit - $export15BeforeLoss, 2));

        // Section 19(3) Ring-Fencing:
        // Reduced-rate (15%) losses can ONLY offset 15% service-export income, never 30% standard income.
        $export15LossApplied = min($export15BeforeLoss, $reduced15LossClaim);
        $export15Taxable = round(max(0.00, $export15BeforeLoss - $export15LossApplied), 2);

        $standard30LossApplied = min($standard30BeforeLoss, $standardLossClaim);
        $standard30Taxable = round(max(0.00, $standard30BeforeLoss - $standard30LossApplied), 2);

        // Unused standard-rate loss may offset remaining 15% export income if permitted
        $remainingStandardLoss = max(0.00, round($standardLossClaim - $standard30LossApplied, 2));
        if ($remainingStandardLoss > 0 && $export15Taxable > 0) {
            $extraOffset = min($export15Taxable, $remainingStandardLoss);
            $export15LossApplied = round($export15LossApplied + $extraOffset, 2);
            $export15Taxable = round($export15Taxable - $extraOffset, 2);
        }

        $totalLossesApplied = round($export15LossApplied + $standard30LossApplied, 2);
        $totalTaxableIncome = round($export15Taxable + $standard30Taxable, 2);

        $rateInfo = $this->annualTaxService->resolveAnnualTaxRate($taxYear);
        $standardRate = $assessment && in_array($assessment->status, ['confirmed', 'paid'], true)
            ? (float) $assessment->applicable_tax_rate
            : (float) $rateInfo['rate_percent'];
        $exportRate = $hasExportRows ? 15.00 : (float) ($assessment?->concessionary_tax_rate ?: 15.00);

        $taxAt15 = round($export15Taxable * ($exportRate / 100.0), 2);
        $taxAt30 = round($standard30Taxable * ($standardRate / 100.0), 2);
        $grossIncomeTax = round($taxAt15 + $taxAt30, 2);

        $totalCreditsAndPayments = (float) ($creditsSummary['total_credits_and_payments'] ?? 0.00);
        $netTaxPayableOrRefundable = round($grossIncomeTax - $totalCreditsAndPayments, 2);

        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $finalPaymentDueDate = sprintf('%04d-09-30', $range['end_year']);

        return [
            'tax_year' => $taxYear,
            'accounting_profit_before_tax' => round($accountingProfit, 2),
            'manual_non_deductible' => round($manualNonDeductible, 2),
            'row_additions' => round($rowAdditions, 2),
            'book_depreciation_add_back' => round($bookDepreciationAddBack, 2),
            'expense_disallowed' => round($expenseDisallowed, 2),
            'balancing_charges' => round($balancingCharges, 2),
            'balancing_allowances' => round($balancingAllowances, 2),
            'non_deductible_expenses' => $nonDeductibleTotal,
            'manual_allowable' => round($manualAllowable, 2),
            'row_deductions' => round($rowDeductions, 2),
            'exempt_income' => round($exemptIncome, 2),
            'allowable_deductions' => $allowableDeductionsTotal,
            'capital_allowances' => round($capitalAllowances, 2),
            'revenue_timing_adjustment' => round($revenueTimingAdjustment, 2),
            'profit_before_losses' => $profitBeforeLosses,
            'eligible_losses_applied' => $totalLossesApplied,
            'export_15_loss_applied' => round($export15LossApplied, 2),
            'standard_30_loss_applied' => round($standard30LossApplied, 2),
            'export_15_taxable_income' => $export15Taxable,
            'standard_30_taxable_income' => $standard30Taxable,
            'total_taxable_income' => $totalTaxableIncome,
            'export_rate_percent' => $exportRate,
            'standard_rate_percent' => $standardRate,
            'tax_at_15' => $taxAt15,
            'tax_at_30' => $taxAt30,
            'gross_income_tax' => $grossIncomeTax,
            'tax_credits_and_payments' => $totalCreditsAndPayments,
            'net_tax_payable_or_refundable' => $netTaxPayableOrRefundable,
            'is_refundable' => $netTaxPayableOrRefundable < 0,
            'final_payment_due_date' => $finalPaymentDueDate,
        ];
    }

    /**
     * Inland Revenue (Amendment) Act, No. 11 of 2026 (certified 3 June 2026):
     * Section 90(3) formula (A - C) / B applies from Y/A 2026/27 onwards.
     * For Y/A 2025/26, the pre-Act 11 regime applied, and Y/A 2025/26's gross income tax
     * becomes Component A for Y/A 2026/27 quarterly instalments.
     *
     * @return array<string, mixed>
     */
    public function calculateAct11InstalmentSchedule(string $taxYear, float $currentYearGrossTax): array
    {
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $startYear = $range['start_year'];

        // Preceding year assessment gross tax (Component A when reviewing 2026/27+)
        $prevShortYear = sprintf('%04d/%02d', $startYear - 1, ($startYear) % 100);
        $prevAssessment = TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', $prevShortYear)
            ->first();

        $isAct11Effective = $startYear >= 2026;
        $componentA = $isAct11Effective
            ? (float) ($prevAssessment?->final_tax_payable ?? $prevAssessment?->estimated_tax_payable ?? 0.00)
            : $currentYearGrossTax;

        $nextShortYear = sprintf('%04d/%02d', $startYear + 1, ($startYear + 2) % 100);

        $instalments = TaxInstalment::where('tax_year', $range['label_short'])
            ->orderBy('instalment_number')
            ->get();

        $cumulativePaidC = 0.00;
        $rows = [];
        $dueDates = [
            1 => sprintf('%04d-08-15', $startYear),
            2 => sprintf('%04d-11-15', $startYear),
            3 => sprintf('%04d-02-15', $startYear + 1),
            4 => sprintf('%04d-05-15', $startYear + 1),
        ];

        for ($q = 1; $q <= 4; $q++) {
            $b = 5 - $q; // 4, 3, 2, 1
            $inst = $instalments->firstWhere('instalment_number', $q);
            $paidBeforeThis = $cumulativePaidC;
            $formulaAmount = max(0.00, round(($componentA - $paidBeforeThis) / $b, 2));

            $paidThis = $inst ? round((float) $inst->actual_paid_amount + (float) $inst->wht_ait_credit, 2) : 0.00;
            $cumulativePaidC = round($cumulativePaidC + $paidThis, 2);

            $rows[] = [
                'instalment_number' => $q,
                'due_date' => $dueDates[$q],
                'component_a' => round($componentA, 2),
                'component_b' => $b,
                'component_c' => round($paidBeforeThis, 2),
                'act11_instalment_amount' => $formulaAmount,
                'paid_or_credited' => $paidThis,
            ];
        }

        return [
            'tax_year' => $range['label_short'],
            'is_act11_effective' => $isAct11Effective,
            'preceding_tax_year' => $prevShortYear,
            'next_tax_year' => $nextShortYear,
            'component_a' => round($componentA, 2),
            'next_year_component_a' => round($currentYearGrossTax, 2),
            'rows' => $rows,
        ];
    }

    /**
     * Apply the reviewed Section 7 figures onto the Annual TaxAssessment (only if NOT confirmed/paid).
     */
    public function applyReviewToAssessment(TaxAssessment $assessment): TaxAssessment
    {
        if ($this->isAssessmentLocked($assessment)) {
            throw new \RuntimeException("Y/A {$assessment->financial_year} assessment is {$assessment->status} and locked. Confirmed or paid assessments cannot be modified.");
        }

        $workspace = $this->buildReviewWorkspace($assessment->financial_year, $assessment);
        $rec = $workspace['reconciliation'];

        return DB::transaction(function () use ($assessment, $rec, $workspace) {
            $old = $assessment->only([
                'non_deductible_expenses',
                'capital_allowances',
                'loss_relief_applied',
                'concessionary_income',
                'concessionary_tax_rate',
                'taxable_profit',
                'estimated_tax_payable',
            ]);

            $netAdjustments = round($rec['total_taxable_income'] - $rec['accounting_profit_before_tax'], 2);
            $effectiveLiability = $assessment->final_tax_payable !== null
                ? (float) $assessment->final_tax_payable
                : $rec['gross_income_tax'];
            $outstanding = max(0.00, round($effectiveLiability - $rec['tax_credits_and_payments'], 2));

            $assessment->update([
                'capital_allowances' => $rec['capital_allowances'],
                'loss_relief_applied' => $rec['eligible_losses_applied'],
                'concessionary_income' => $rec['export_15_taxable_income'],
                'concessionary_tax_rate' => ($workspace['export_summary']['eligible_count'] ?? 0) > 0 ? 15.00 : 0.00,
                'net_tax_adjustments' => $netAdjustments,
                'taxable_profit' => $rec['total_taxable_income'],
                'estimated_tax_payable' => $rec['gross_income_tax'],
                'outstanding_tax' => $outstanding,
            ]);

            $updated = $assessment->fresh(['adjustments', 'payments']);

            FinanceAuditLog::log(
                actionType: 'tax_review_applied_to_assessment',
                module: 'tax',
                recordId: $updated->id,
                recordType: TaxAssessment::class,
                oldValue: $old,
                newValue: $updated->only(array_keys($old)),
                reason: "Applied FY {$updated->financial_year} Tax Review schedules (Revenue, Fixed Assets, Sec 19 Losses, 15% Export Test) to Annual Assessment"
            );

            return $updated;
        });
    }

    /**
     * Sync Amendment Act No. 11 of 2026 (A - C) / B calculated amounts onto unpaid TaxInstalment rows.
     */
    public function syncAct11InstalmentsToSchedule(string $taxYear, int $userId): int
    {
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];
        $schedule = $this->calculateAct11InstalmentSchedule($shortYear, 0.00);

        if (! $schedule['is_act11_effective']) {
            return 0;
        }

        $this->annualTaxService->ensureQuarterlyInstalments($shortYear, $schedule['component_a']);
        $updatedCount = 0;

        DB::transaction(function () use ($shortYear, $schedule, $userId, &$updatedCount) {
            foreach ($schedule['rows'] as $row) {
                $inst = TaxInstalment::where('tax_year', $shortYear)
                    ->where('instalment_number', $row['instalment_number'])
                    ->first();

                if (! $inst || $inst->status === 'paid') {
                    continue;
                }

                $inst->update([
                    'calculation_basis' => 'act_11_2026_preceding_year',
                    'calculated_amount' => $row['act11_instalment_amount'],
                    'formula_notes' => "Sec. 90(3) Act No. 11 of 2026: (A {$row['component_a']} - C {$row['component_c']}) / B {$row['component_b']}",
                    'recorded_by' => $userId,
                ]);
                $this->annualTaxService->refreshInstalmentStatus($inst);
                $updatedCount++;
            }
        });

        return $updatedCount;
    }
}
