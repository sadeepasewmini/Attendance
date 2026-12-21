<?php

namespace App\Services\Finance;

use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\MonthlyPlLine;
use App\Models\Finance\TaxAdjustment;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxFinancialYear;
use App\Models\Finance\TaxIncomeClassification;
use App\Models\Finance\TaxRateRule;
use Illuminate\Support\Facades\Schema;

class AdvancedTaxFoundationService
{
    public function __construct(
        protected AnnualTaxService $annualTaxService,
        protected TaxReviewService $taxReviewService
    ) {}

    public function hasFoundationTables(): bool
    {
        return Schema::hasTable('tax_financial_years');
    }

    /**
     * Ensure a TaxFinancialYear row exists for the requested Y/A (e.g. 2025/26).
     */
    public function ensureFinancialYear(string $taxYear): ?TaxFinancialYear
    {
        if (! $this->hasFoundationTables()) {
            return null;
        }

        $range = $this->annualTaxService->parseAssessmentYear($taxYear);

        return TaxFinancialYear::firstOrCreate(
            ['year_label' => $range['label_short']],
            [
                'start_date' => $range['start_date']->toDateString(),
                'end_date' => $range['end_date']->toDateString(),
                'status' => 'open',
                'opening_loss_balance' => 0.00,
                'opening_credit_balance' => 0.00,
                'rule_version' => 'v'.$range['start_year'].'.1',
                'legislation_verified' => false,
            ]
        );
    }

    /**
     * Company Tax Profile (Section 5).
     *
     * @return array<string, mixed>
     */
    public function getCompanyTaxProfile(): array
    {
        return [
            'company_name' => (string) FinanceSetting::get('tax_company_name', 'INSCRIPT (PVT) LTD'),
            'country' => (string) FinanceSetting::get('tax_country_code', 'LK'),
            'entity_type' => (string) FinanceSetting::get('tax_organization_type', 'private_limited'),
            'business_type' => 'Private Limited Company (Web, Software, Hosting, Subscriptions & Maintenance)',
            'accounting_period' => '1 April – 31 March',
            'tin' => (string) FinanceSetting::get('tax_tin_number', 'Pending TIN Entry'),
            'accounting_method' => (string) FinanceSetting::get('tax_accounting_method', 'Accrual Basis (Sec. 23 & SLFRS 15)'),
            'currency' => finance_currency_code(),
        ];
    }

    /**
     * 2026 Amendment Review Log (Section 23) — Inland Revenue (Amendment) Act No. 11 of 2026.
     *
     * @return array<int, array<string, mixed>>
     */
    public function get2026AmendmentReview(string $taxYear): array
    {
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $is202526 = $range['start_year'] === 2025;

        return [
            [
                'provision' => 'Section 90(3) – Quarterly Instalments & Discontinuation of SET',
                'effective_date' => '2026-04-01 (Y/A 2026/27 onwards)',
                'applies_fy_2025_26' => false,
                'applies_future_years' => true,
                'impact' => $is202526
                    ? 'Does NOT retroactively alter FY 2025/26 liability, but FY 2025/26 Gross Income Tax becomes Component A for Y/A 2026/27 instalments (A - C) / B.'
                    : 'Applies to this Y/A: SET discontinued; instalments use (A - C) / B based on preceding Y/A gross tax.',
                'source' => 'Inland Revenue (Amendment) Act No. 11 of 2026 (certified 3 June 2026) & IRD Circular SEC/2026/E/06',
            ],
            [
                'provision' => 'Capital Gains Tax Rate Revisions (Individuals 15%, Trusts/NGOs 30%)',
                'effective_date' => '2026-06-03',
                'applies_fy_2025_26' => false,
                'applies_future_years' => true,
                'impact' => 'Corporate CGT rate remains 30%; verify any asset disposal proceeds > cost with tax advisor.',
                'source' => 'Inland Revenue (Amendment) Act No. 11 of 2026',
            ],
            [
                'provision' => 'Section 185A / Mandatory TIN & Prosecution Enforcement',
                'effective_date' => '2026-06-03',
                'applies_fy_2025_26' => true,
                'applies_future_years' => true,
                'impact' => 'Heightened compliance risk for late return filing or missing TIN registration.',
                'source' => 'Inland Revenue (Amendment) Act No. 11 of 2026',
            ],
            [
                'provision' => 'SSCL Registration Threshold Reduction (Rs. 60M -> Rs. 36M/yr)',
                'effective_date' => '2026-07-01',
                'applies_fy_2025_26' => false,
                'applies_future_years' => true,
                'impact' => 'Applies from 1 July 2026 (Rs. 9M/quarter or Rs. 36M/4 quarters).',
                'source' => 'SSCL (Amendment) Act No. 10 of 2026',
            ],
        ];
    }

    /**
     * Build Tax Dashboard KPIs, 4 Charts (A-D), and 10-Step Guided Wizard State.
     *
     * @return array<string, mixed>
     */
    public function buildDashboardBundle(string $taxYear, ?TaxAssessment $assessment, array $reviewWorkspace): array
    {
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];
        $accounting = $this->annualTaxService->getAnnualAccountingResults($shortYear);
        $rec = $reviewWorkspace['reconciliation'];

        $financialYear = $this->ensureFinancialYear($shortYear);
        $financialYears = $this->hasFoundationTables()
            ? TaxFinancialYear::orderByDesc('year_label')->get()
            : collect();

        $pendingReviews = ($reviewWorkspace['checklist']->where('status', 'pending')->count())
            + (Schema::hasTable('tax_income_classifications')
                ? TaxIncomeClassification::where('tax_year', $shortYear)->whereIn('eligibility_status', ['not_reviewed', 'pending_evidence', 'under_review'])->count()
                : 0);

        $unverifiedAdjustments = $assessment
            ? TaxAdjustment::where('assessment_id', $assessment->id)
                ->when(Schema::hasColumn('tax_adjustments', 'status'), fn ($q) => $q->whereIn('status', ['draft', 'submitted', 'under_review']))
                ->count()
            : 0;

        // Chart A: Income Breakdown
        $qualifyingExport = (float) ($reviewWorkspace['export_summary']['qualifying_gross_lkr'] ?? 0.00);
        $nonQualifyingForeign = (float) ($reviewWorkspace['export_contracts']->where('is_eligible_15_percent', false)->sum('lkr_gross_income') ?? 0.00);
        $localIncome = max(0.00, round($accounting['total_income'] - $qualifyingExport - $nonQualifyingForeign, 2));

        $chartIncome = [
            'Local Business Income' => $localIncome,
            'Qualifying Service-Export Income' => $qualifyingExport,
            'Other Foreign-Source Income' => $nonQualifyingForeign,
            'Other Taxable Timing Income' => max(0.00, (float) $rec['revenue_timing_adjustment']),
        ];

        // Chart B: Expense Breakdown (from MonthlyPlLine categories or FinanceTransactions)
        $txExpenses = FinanceTransaction::with('category')
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$range['start_date']->toDateString(), $range['end_date']->toDateString()])
            ->get();

        $bucketSums = [
            'Employee Salaries' => 0.00,
            'Office Expenses' => 0.00,
            'Software & Hosting' => 0.00,
            'Marketing' => 0.00,
            'Professional Fees' => 0.00,
            'Other Business Expenses' => 0.00,
        ];
        foreach ($txExpenses as $tx) {
            $catName = strtolower((string) ($tx->category?->name ?? $tx->description ?? ''));
            $amt = (float) $tx->amount;
            if (str_contains($catName, 'salary') || str_contains($catName, 'payroll') || str_contains($catName, 'epf')) {
                $bucketSums['Employee Salaries'] += $amt;
            } elseif (str_contains($catName, 'host') || str_contains($catName, 'software') || str_contains($catName, 'cloud') || str_contains($catName, 'server')) {
                $bucketSums['Software & Hosting'] += $amt;
            } elseif (str_contains($catName, 'market') || str_contains($catName, 'advert')) {
                $bucketSums['Marketing'] += $amt;
            } elseif (str_contains($catName, 'audit') || str_contains($catName, 'legal') || str_contains($catName, 'account') || str_contains($catName, 'consult')) {
                $bucketSums['Professional Fees'] += $amt;
            } elseif (str_contains($catName, 'rent') || str_contains($catName, 'office') || str_contains($catName, 'electric') || str_contains($catName, 'internet')) {
                $bucketSums['Office Expenses'] += $amt;
            } else {
                $bucketSums['Other Business Expenses'] += $amt;
            }
        }
        $chartExpense = array_map(fn ($v) => round($v, 2), $bucketSums);

        // Chart C: Tax Position
        $chartPosition = [
            'Accounting Profit' => (float) $rec['accounting_profit_before_tax'],
            'Taxable Profit' => (float) $rec['total_taxable_income'],
            'Gross Tax' => (float) $rec['gross_income_tax'],
            'Tax Credits & Paid' => (float) $rec['tax_credits_and_payments'],
            'Net Tax Payable' => max(0.00, (float) $rec['net_tax_payable_or_refundable']),
        ];

        // Chart D: Annual Tax Trend
        $trendAssessments = TaxAssessment::where('assessment_scope', 'annual')
            ->orderBy('financial_year')
            ->get(['financial_year', 'taxable_profit', 'estimated_tax_payable', 'final_tax_payable']);

        $chartTrend = $trendAssessments->map(fn ($a) => [
            'year' => $a->financial_year,
            'taxable_profit' => (float) $a->taxable_profit,
            'tax_liability' => (float) ($a->final_tax_payable ?? $a->estimated_tax_payable),
        ])->values()->all();

        // 10-Step Guided Wizard (Section 20)
        $wizardSteps = [
            ['step' => 1, 'title' => 'Select Financial Year', 'section' => 'financial_years', 'done' => $financialYear !== null],
            ['step' => 2, 'title' => 'Import Accounting Data', 'section' => 'dashboard', 'done' => $accounting['months_recorded'] > 0],
            ['step' => 3, 'title' => 'Review Revenue', 'section' => 'revenue_review', 'done' => ($reviewWorkspace['revenue_summary']['count'] ?? 0) > 0],
            ['step' => 4, 'title' => 'Review Expenses', 'section' => 'expense_review', 'done' => ($reviewWorkspace['expense_summary']['count'] ?? 0) > 0],
            ['step' => 5, 'title' => 'Review Foreign Income', 'section' => 'foreign_export', 'done' => ($reviewWorkspace['export_summary']['count'] ?? 0) > 0],
            ['step' => 6, 'title' => 'Capital Allowances & Losses', 'section' => 'capital_allowances', 'done' => ($reviewWorkspace['asset_summary']['count'] ?? 0) > 0],
            ['step' => 7, 'title' => 'Review Tax Adjustments', 'section' => 'adjustments', 'done' => $assessment && ($assessment->adjustments->count() > 0 || $assessment->net_tax_adjustments != 0)],
            ['step' => 8, 'title' => 'Calculate Tax', 'section' => 'computation', 'done' => $assessment !== null],
            ['step' => 9, 'title' => 'Review and Approve', 'section' => 'reconciliation', 'done' => $assessment && in_array($assessment->status, ['confirmed', 'paid'], true)],
            ['step' => 10, 'title' => 'Generate Final Reports', 'section' => 'reports', 'done' => $assessment && in_array($assessment->status, ['confirmed', 'paid'], true)],
        ];

        $auditLogs = FinanceAuditLog::where('module', 'tax')
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        $rateRules = TaxRateRule::where(function ($q) use ($range) {
            $q->where('tax_year', $range['label_short'])->orWhere('tax_year', $range['label_full']);
        })->orderByDesc('id')->get();

        $hasVerifiedRule = $rateRules->where('status', 'approved')->isNotEmpty() || ($financialYear?->legislation_verified ?? false);

        return [
            'financial_year' => $financialYear,
            'financial_years' => $financialYears,
            'company_profile' => $this->getCompanyTaxProfile(),
            'amendments_2026' => $this->get2026AmendmentReview($shortYear),
            'has_verified_rule' => $hasVerifiedRule,
            'kpis' => [
                'accounting_profit' => (float) $rec['accounting_profit_before_tax'],
                'total_income' => $accounting['total_income'],
                'total_expenses' => $accounting['total_expenses'],
                'taxable_profit' => (float) $rec['total_taxable_income'],
                'standard_income' => (float) $rec['standard_30_taxable_income'],
                'export_income' => (float) $rec['export_15_taxable_income'],
                'gross_tax' => (float) $rec['gross_income_tax'],
                'verified_credits' => (float) ($reviewWorkspace['credits_summary']['wht_ait_credits'] + $reviewWorkspace['credits_summary']['manual_credits']),
                'tax_paid' => (float) $reviewWorkspace['credits_summary']['cash_payments'],
                'remaining_payable' => max(0.00, (float) $rec['net_tax_payable_or_refundable']),
                'refundable' => $rec['is_refundable'] ? abs((float) $rec['net_tax_payable_or_refundable']) : 0.00,
                'pending_reviews' => $pendingReviews,
                'unverified_adjustments' => $unverifiedAdjustments,
                'months_recorded' => $accounting['months_recorded'],
                'last_calculated_at' => $assessment?->updated_at?->format('d M Y, H:i') ?? 'Not calculated',
            ],
            'charts' => [
                'income' => $chartIncome,
                'expense' => $chartExpense,
                'position' => $chartPosition,
                'trend' => $chartTrend,
            ],
            'wizard_steps' => $wizardSteps,
            'rate_rules' => $rateRules,
            'audit_logs' => $auditLogs,
        ];
    }
}
