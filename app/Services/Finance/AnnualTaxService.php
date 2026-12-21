<?php

namespace App\Services\Finance;

use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use App\Models\Finance\TaxInstalment;
use App\Models\Finance\TaxPayment;
use App\Models\Finance\TaxRateRule;
use App\Models\Finance\TaxReserveEntry;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnnualTaxService
{
    public function __construct(
        protected FinanceSettings $settings
    ) {}

    /**
     * Parse a Sri Lankan Year of Assessment string (e.g. '2026/27' or '2026/2027') or date.
     *
     * @return array{start_year: int, end_year: int, label_short: string, label_full: string, start_date: Carbon, end_date: Carbon, description: string, months: array<int, array{year: int, month: int}>}
     */
    public function parseAssessmentYear(?string $taxYear = null): array
    {
        if ($taxYear && preg_match('/^(\d{4})\s*\/\s*(\d{2,4})$/', trim($taxYear), $m)) {
            $startYear = (int) $m[1];
            $endYear = $startYear + 1;
            $range = TaxConfiguration::getAssessmentYearRange(Carbon::createFromDate($startYear, 4, 1));
        } else {
            $range = TaxConfiguration::getAssessmentYearRange();
        }

        $months = [];
        for ($m = 4; $m <= 12; $m++) {
            $months[] = ['year' => $range['start_year'], 'month' => $m];
        }
        for ($m = 1; $m <= 3; $m++) {
            $months[] = ['year' => $range['end_year'], 'month' => $m];
        }

        return array_merge($range, ['months' => $months]);
    }

    /**
     * Retrieve the 12 monthly P&L accounting results (April–March) for a Year of Assessment.
     *
     * @return array{months: Collection, accounting_profit_before_tax: float, total_income: float, total_expenses: float, months_recorded: int}
     */
    public function getAnnualAccountingResults(string $taxYear): array
    {
        $range = $this->parseAssessmentYear($taxYear);
        $startYear = $range['start_year'];
        $endYear = $range['end_year'];

        $statements = MonthlyPlStatement::where(function ($q) use ($startYear, $endYear) {
            $q->where(function ($sub) use ($startYear) {
                $sub->where('year', $startYear)->whereBetween('month', [4, 12]);
            })->orWhere(function ($sub) use ($endYear) {
                $sub->where('year', $endYear)->whereBetween('month', [1, 3]);
            });
        })
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $totalIncome = round((float) $statements->sum('total_income'), 2);
        $totalExpenses = round((float) $statements->sum('total_expenses'), 2);
        $accountingProfit = round((float) $statements->sum('net_profit'), 2);

        return [
            'months' => $statements,
            'accounting_profit_before_tax' => $accountingProfit,
            'total_income' => $totalIncome,
            'total_expenses' => $totalExpenses,
            'months_recorded' => $statements->count(),
        ];
    }

    /**
     * Resolve the applicable corporate income tax rate for a Year of Assessment and organization profile.
     *
     * @return array{rate_percent: float, is_exempt: bool, rule: ?TaxRateRule, source: string}
     */
    public function resolveAnnualTaxRate(
        string $taxYear,
        ?string $organizationType = null,
        ?string $businessSector = null,
        ?string $incomeCategory = null
    ): array {
        $range = $this->parseAssessmentYear($taxYear);
        $orgType = $organizationType ?: (string) FinanceSetting::get('tax_organization_type', 'private_limited');
        $sector = $businessSector ?: (string) FinanceSetting::get('tax_business_sector', 'Information Technology / Workforce Services');
        $category = $incomeCategory ?: 'standard_business_income';

        $ruleQuery = TaxRateRule::where('status', 'approved')
            ->where(function ($q) use ($range) {
                $q->where('tax_year', $range['label_short'])
                    ->orWhere('tax_year', $range['label_full']);
            })
            ->where('organization_type', $orgType)
            ->orderByDesc('effective_from')
            ->orderByDesc('id');

        $rules = $ruleQuery->get();

        $matchedRule = $rules->first(function (TaxRateRule $rule) use ($sector, $category) {
            if ($rule->requires_export_verification && ! $rule->export_conditions_verified) {
                return false;
            }
            $sectorMatch = ! $rule->business_sector || strcasecmp($rule->business_sector, $sector) === 0 || $rule->business_sector === 'all';
            $catMatch = ! $rule->income_category || strcasecmp($rule->income_category, $category) === 0 || $rule->income_category === 'all';

            return $sectorMatch && $catMatch;
        });

        if ($matchedRule) {
            return [
                'rate_percent' => $matchedRule->is_exempt ? 0.00 : (float) $matchedRule->rate_percent,
                'is_exempt' => (bool) $matchedRule->is_exempt,
                'rule' => $matchedRule,
                'source' => 'tax_rate_rule',
            ];
        }

        $config = TaxConfiguration::whereIn('tax_year', [$range['label_short'], $range['label_full']])
            ->first();

        if ($config) {
            return [
                'rate_percent' => (float) $config->standard_rate_percent,
                'is_exempt' => false,
                'rule' => null,
                'source' => 'tax_configuration',
            ];
        }

        return [
            'rate_percent' => $this->settings->getCorporateTaxRate(),
            'is_exempt' => false,
            'rule' => null,
            'source' => 'finance_settings',
        ];
    }

    /**
     * Get or create the Annual TaxAssessment for a Sri Lankan Year of Assessment (April–March),
     * and recalculate it from the 12-month combined accounting profit without modifying monthly P&L.
     */
    public function syncAnnualAssessment(string $taxYear, bool $createIfMissing = true): ?TaxAssessment
    {
        $range = $this->parseAssessmentYear($taxYear);
        $accounting = $this->getAnnualAccountingResults($range['label_short']);
        $orgType = (string) FinanceSetting::get('tax_organization_type', 'private_limited');
        $rateInfo = $this->resolveAnnualTaxRate($range['label_short'], $orgType);

        $assessment = TaxAssessment::with(['adjustments', 'payments'])
            ->where('assessment_scope', 'annual')
            ->where(function ($q) use ($range) {
                $q->where('financial_year', $range['label_short'])
                    ->orWhere('financial_year', $range['label_full']);
            })
            ->first();

        if (! $assessment && ! $createIfMissing) {
            return null;
        }

        if (! $assessment) {
            $assessment = TaxAssessment::create([
                'financial_year' => $range['label_short'],
                'period_month' => $range['end_date']->toDateString(),
                'assessment_scope' => 'annual',
                'organization_type' => $orgType,
                'accounting_profit_before_tax' => $accounting['accounting_profit_before_tax'],
                'allowable_expenses' => 0.00,
                'non_deductible_expenses' => 0.00,
                'capital_allowances' => 0.00,
                'loss_relief_applied' => 0.00,
                'exempt_income' => 0.00,
                'concessionary_income' => 0.00,
                'concessionary_tax_rate' => 0.00,
                'net_tax_adjustments' => 0.00,
                'taxable_profit' => max(0.00, $accounting['accounting_profit_before_tax']),
                'applicable_tax_rate' => $rateInfo['rate_percent'],
                'tax_rate_rule_id' => $rateInfo['rule']?->id,
                'estimated_tax_payable' => 0.00,
                'final_tax_payable' => null,
                'tax_credits' => 0.00,
                'tax_payments' => 0.00,
                'outstanding_tax' => 0.00,
                'status' => 'estimated',
            ]);
        }

        return $this->recalculateAnnualAssessment($assessment, $accounting['accounting_profit_before_tax'], $rateInfo);
    }

    /**
     * Recalculate an Annual TaxAssessment using combined April–March profit, adjustments,
     * capital allowances, loss relief, exemptions, concessionary income, payments, and credits.
     */
    public function recalculateAnnualAssessment(
        TaxAssessment $assessment,
        ?float $accountingProfitOverride = null,
        ?array $rateInfoOverride = null
    ): TaxAssessment {
        $assessment->loadMissing(['adjustments', 'payments']);
        $range = $this->parseAssessmentYear($assessment->financial_year);

        $accountingProfit = $accountingProfitOverride ?? $this->getAnnualAccountingResults($range['label_short'])['accounting_profit_before_tax'];
        $orgType = $assessment->organization_type ?: (string) FinanceSetting::get('tax_organization_type', 'private_limited');
        $rateInfo = $rateInfoOverride ?? $this->resolveAnnualTaxRate($range['label_short'], $orgType);

        $rowAdditions = (float) $assessment->adjustments->where('type', 'addition')->sum('amount');
        $rowDeductions = (float) $assessment->adjustments->where('type', 'deduction')->sum('amount');

        $nonDeductible = (float) $assessment->non_deductible_expenses;
        $allowableDeductions = (float) $assessment->allowable_expenses;
        $capitalAllowances = (float) $assessment->capital_allowances;
        $lossRelief = (float) $assessment->loss_relief_applied;
        $exemptIncome = (float) $assessment->exempt_income;

        $netAdjustments = round(($nonDeductible + $rowAdditions) - ($allowableDeductions + $rowDeductions + $capitalAllowances + $lossRelief + $exemptIncome), 2);
        $taxableProfit = round($accountingProfit + $netAdjustments, 2);

        $isLocked = in_array($assessment->status, ['confirmed', 'paid'], true);

        $applicableRate = $isLocked
            ? (float) $assessment->applicable_tax_rate
            : (float) $rateInfo['rate_percent'];

        $concessionaryIncome = min(max(0.0, $taxableProfit), max(0.0, (float) $assessment->concessionary_income));
        $concessionaryRate = (float) ($assessment->concessionary_tax_rate ?? 0.0);
        $standardTaxable = max(0.0, $taxableProfit - $concessionaryIncome);

        $estimatedTax = $isLocked
            ? (float) $assessment->estimated_tax_payable
            : ($taxableProfit > 0
                ? round(($standardTaxable * ($applicableRate / 100.0)) + ($concessionaryIncome * ($concessionaryRate / 100.0)), 2)
                : 0.00);

        $effectiveLiability = $assessment->final_tax_payable !== null
            ? (float) $assessment->final_tax_payable
            : $estimatedTax;

        // Actual tax payments: payments directly on the annual assessment + payments linked to this Y/A's instalments
        $instalmentPaymentIds = TaxInstalment::where(function ($q) use ($range) {
            $q->where('tax_year', $range['label_short'])->orWhere('tax_year', $range['label_full']);
        })->pluck('id');

        $paymentsQuery = TaxPayment::where('assessment_id', $assessment->id);
        if ($instalmentPaymentIds->isNotEmpty()) {
            $paymentsQuery->orWhereIn('instalment_id', $instalmentPaymentIds);
        }
        $actualPayments = $paymentsQuery->get()->unique('id');
        $totalPaid = round((float) $actualPayments->sum('amount'), 2);
        $paymentWhtCredits = round((float) $actualPayments->sum('wht_ait_credit'), 2);
        $totalCredits = round((float) $assessment->tax_credits + $paymentWhtCredits, 2);

        $outstanding = max(0.00, round($effectiveLiability - $totalPaid - $totalCredits, 2));

        $newStatus = $assessment->status;
        if ($totalPaid > 0 && $outstanding <= 0.01 && $effectiveLiability > 0) {
            $newStatus = 'paid';
        } elseif ($assessment->status === 'paid' && $outstanding > 0.01) {
            $newStatus = 'confirmed';
        }

        $assessment->update(array_merge([
            'financial_year' => $range['label_short'],
            'assessment_scope' => 'annual',
            'organization_type' => $orgType,
            'applicable_tax_rate' => $applicableRate,
            'tax_rate_rule_id' => $rateInfo['rule']?->id ?? $assessment->tax_rate_rule_id,
            'tax_payments' => $totalPaid,
            'outstanding_tax' => $outstanding,
            'status' => $newStatus,
        ], $isLocked ? [] : [
            'accounting_profit_before_tax' => $accountingProfit,
            'net_tax_adjustments' => $netAdjustments,
            'taxable_profit' => $taxableProfit,
            'estimated_tax_payable' => $estimatedTax,
        ]));

        return $assessment->fresh(['adjustments', 'payments']);
    }

    /**
     * Ensure the 4 statutory Sri Lankan quarterly tax instalments exist for the Year of Assessment:
     * Q1: 15 Aug | Q2: 15 Nov | Q3: 15 Feb (following year) | Q4: 15 May (following year).
     *
     * @return Collection<int, TaxInstalment>
     */
    public function ensureQuarterlyInstalments(string $taxYear, float $annualEstimatedTax): Collection
    {
        $range = $this->parseAssessmentYear($taxYear);
        $startYear = $range['start_year'];
        $endYear = $range['end_year'];

        $schedule = [
            1 => ['due_date' => sprintf('%04d-08-15', $startYear), 'label' => '1st Quarterly Instalment (15 Aug)'],
            2 => ['due_date' => sprintf('%04d-11-15', $startYear), 'label' => '2nd Quarterly Instalment (15 Nov)'],
            3 => ['due_date' => sprintf('%04d-02-15', $endYear), 'label' => '3rd Quarterly Instalment (15 Feb)'],
            4 => ['due_date' => sprintf('%04d-05-15', $endYear), 'label' => '4th Quarterly Instalment (15 May)'],
        ];

        $defaultNotes = $range['label_short'] === '2026/27'
            ? 'Sri Lanka IRD Quarterly Instalment Framework (verify against Circular SEC/2026/E/06 (Re-Revised)). Configurable per Y/A.'
            : 'Sri Lanka IRD Quarterly Self-Assessment Instalment Schedule (configurable per Y/A).';

        $instalments = collect();
        foreach ($schedule as $num => $meta) {
            $instalment = TaxInstalment::firstOrCreate(
                [
                    'tax_year' => $range['label_short'],
                    'instalment_number' => $num,
                ],
                [
                    'due_date' => $meta['due_date'],
                    'calculation_basis' => 'estimated_annual_configurable',
                    'formula_notes' => $defaultNotes,
                    'calculated_amount' => 0.00,
                    'actual_paid_amount' => 0.00,
                    'wht_ait_credit' => 0.00,
                    'outstanding_balance' => 0.00,
                    'status' => $annualEstimatedTax <= 0 ? 'not_required' : 'pending',
                ]
            );

            $instalments->push($this->refreshInstalmentStatus($instalment));
        }

        return $instalments->sortBy('instalment_number')->values();
    }

    /**
     * Recalculate an instalment's paid total, credits, outstanding balance, and status from actual TaxPayments.
     */
    public function refreshInstalmentStatus(TaxInstalment $instalment): TaxInstalment
    {
        $payments = $instalment->payments()->orderByDesc('payment_date')->get();
        $paid = round((float) $payments->sum('amount'), 2);
        $credits = round((float) $payments->sum('wht_ait_credit'), 2);
        $calculated = round((float) $instalment->calculated_amount, 2);
        $outstanding = max(0.00, round($calculated - $paid - $credits, 2));

        $status = $instalment->status;
        if ($calculated <= 0 && $paid <= 0 && $status === 'not_required') {
            $status = 'not_required';
        } elseif ($calculated > 0 && $outstanding <= 0.01 && ($paid > 0 || $credits > 0)) {
            $status = 'paid';
        } elseif ($paid > 0 || $credits > 0) {
            $status = 'partial';
        } elseif ($calculated > 0 && $instalment->due_date && $instalment->due_date->isPast()) {
            $status = 'overdue';
        } else {
            $status = $calculated <= 0 && $instalment->status === 'not_required' ? 'not_required' : 'pending';
        }

        $latestPayment = $payments->first();

        $instalment->update([
            'actual_paid_amount' => $paid,
            'wht_ait_credit' => $credits,
            'outstanding_balance' => $outstanding,
            'payment_date' => $latestPayment?->payment_date ?? $instalment->payment_date,
            'payment_reference' => $latestPayment?->payment_reference ?? $instalment->payment_reference,
            'status' => $status,
        ]);

        return $instalment->fresh();
    }

    /**
     * Identify historical monthly TaxAssessment records created under the old monthly 30% calculation.
     * Preserves all records and distinguishes unapproved estimates from records carrying actual payments.
     */
    public function getHistoricalMonthlyAssessments(?string $taxYear = null): Collection
    {
        $query = TaxAssessment::with(['payments', 'adjustments'])
            ->where('assessment_scope', 'monthly')
            ->orderByDesc('period_month');

        if ($taxYear) {
            $range = $this->parseAssessmentYear($taxYear);
            $query->where(function ($q) use ($range) {
                $q->where('financial_year', $range['label_short'])
                    ->orWhere('financial_year', $range['label_full'])
                    ->orWhereBetween('period_month', [
                        $range['start_date']->toDateString(),
                        $range['end_date']->toDateString(),
                    ]);
            });
        }

        return $query->get();
    }

    /**
     * Reconcile actual payments recorded on legacy monthly assessments onto the Annual TaxAssessment
     * without deleting historical records or double-counting payments.
     */
    public function reconcileHistoricalPaymentsToAnnual(TaxAssessment $annualAssessment): int
    {
        $range = $this->parseAssessmentYear($annualAssessment->financial_year);
        $historicalIds = $this->getHistoricalMonthlyAssessments($range['label_short'])->pluck('id');

        if ($historicalIds->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($annualAssessment, $historicalIds) {
            $payments = TaxPayment::whereIn('assessment_id', $historicalIds)->get();
            $movedCount = 0;

            foreach ($payments as $payment) {
                $oldAssessmentId = $payment->assessment_id;
                $payment->update([
                    'assessment_id' => $annualAssessment->id,
                    'notes' => trim(($payment->notes ? $payment->notes.' | ' : '')."Reconciled from legacy monthly assessment #{$oldAssessmentId}"),
                ]);
                $movedCount++;
            }

            if ($movedCount > 0) {
                $this->recalculateAnnualAssessment($annualAssessment);

                FinanceAuditLog::log(
                    actionType: 'historical_tax_payments_reconciled',
                    module: 'tax',
                    recordId: $annualAssessment->id,
                    recordType: TaxAssessment::class,
                    newValue: [
                        'reconciled_payment_count' => $movedCount,
                        'annual_tax_payments' => $annualAssessment->fresh()->tax_payments,
                    ],
                    reason: "Reconciled {$movedCount} historical IRD tax payment(s) to annual assessment {$annualAssessment->financial_year}"
                );
            }

            return $movedCount;
        });
    }

    public function isTaxReserveEnabled(): bool
    {
        return (string) FinanceSetting::get('tax_reserve_enabled', '0') === '1';
    }

    public function getTaxReserveSummary(string $taxYear): array
    {
        $range = $this->parseAssessmentYear($taxYear);
        $entries = TaxReserveEntry::where(function ($q) use ($range) {
            $q->where('tax_year', $range['label_short'])
                ->orWhere('tax_year', $range['label_full']);
        })
            ->orderByDesc('period_month')
            ->orderByDesc('id')
            ->get();

        return [
            'enabled' => $this->isTaxReserveEnabled(),
            'default_mode' => (string) FinanceSetting::get('tax_reserve_mode', 'percentage'),
            'default_rate_percent' => (float) FinanceSetting::get('tax_reserve_rate_percent', '15.00'),
            'default_fixed_amount' => (float) FinanceSetting::get('tax_reserve_fixed_amount', '0.00'),
            'total_reserved' => round((float) $entries->sum('effective_reserve_amount'), 2),
            'total_transferred' => round((float) $entries->where('transferred_to_bank', true)->sum('effective_reserve_amount'), 2),
            'entries' => $entries,
        ];
    }
}
