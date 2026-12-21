<?php

namespace App\Services\Finance;

use App\Models\Finance\FinanceAuditLog;
use App\Models\Finance\Payroll;
use App\Models\Finance\TaxApitRecord;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxPayment;
use App\Models\Finance\TaxStatutoryParameter;
use App\Models\Finance\TaxWithholdingEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TaxApitWhtService
{
    public function __construct(
        protected AnnualTaxService $annualTaxService,
        protected TaxReviewService $taxReviewService
    ) {}

    public function hasPhase2Tables(): bool
    {
        return Schema::hasTable('tax_withholding_entries')
            && Schema::hasColumn('tax_withholding_entries', 'tax_year')
            && Schema::hasTable('tax_apit_records')
            && Schema::hasColumn('tax_apit_records', 'tax_year');
    }

    /**
     * Build summary for WHT/AIT & Payroll APIT tab.
     *
     * @return array<string, mixed>
     */
    public function buildSummary(string $taxYear): array
    {
        $ready = $this->hasPhase2Tables();
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];

        $whtEntries = $ready
            ? TaxWithholdingEntry::where('tax_year', $shortYear)->orderByDesc('transaction_date')->orderByDesc('id')->get()
            : collect();

        $apitRecords = $ready
            ? TaxApitRecord::where('tax_year', $shortYear)->orderByDesc('period_month')->orderBy('employee_name')->get()
            : collect();

        $payrolls = Payroll::whereBetween('payroll_month', [
            $range['start_date']->toDateString(),
            $range['end_date']->toDateString(),
        ])->orderByDesc('payroll_month')->get();

        $suffered = $whtEntries->where('direction', 'suffered_by_us');
        $deducted = $whtEntries->where('direction', 'deducted_by_us');

        return [
            'ready' => $ready,
            'wht_entries' => $whtEntries,
            'suffered_total' => round((float) $suffered->sum('tax_amount'), 2),
            'suffered_matched_total' => round((float) $suffered->where('matched_to_cit', true)->sum('tax_amount'), 2),
            'deducted_payable_total' => round((float) $deducted->sum('tax_amount'), 2),
            'deducted_unpaid_total' => round((float) $deducted->where('status', 'pending')->sum('tax_amount'), 2),
            'apit_records' => $apitRecords,
            'apit_total' => round((float) $apitRecords->sum('apit_amount'), 2),
            'apit_unremitted_total' => round((float) $apitRecords->where('status', 'calculated')->sum('apit_amount'), 2),
            'payrolls' => $payrolls,
        ];
    }

    /**
     * Read-only sync of monthly PayrollItems into TaxApitRecord (does not alter Payroll or PayrollItem).
     */
    public function syncPayrollApit(string $taxYear, Payroll $payroll, int $userId): int
    {
        if (! $this->hasPhase2Tables()) {
            return 0;
        }

        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];
        $payroll->loadMissing('items.employee');

        $reliefParam = Schema::hasTable('tax_statutory_parameters')
            ? TaxStatutoryParameter::where('tax_year', $shortYear)->where('param_key', 'apit_monthly_relief')->first()
            : null;
        $monthlyRelief = (float) ($reliefParam?->value ?? 150000.00);

        $periodMonth = Carbon::parse($payroll->payroll_month)->startOfMonth();
        $dueDate = $periodMonth->copy()->addMonthNoOverflow()->day(15)->toDateString();

        $count = 0;
        DB::transaction(function () use ($payroll, $shortYear, $monthlyRelief, $periodMonth, $dueDate, $userId, &$count) {
            foreach ($payroll->items as $item) {
                $gross = (float) $item->gross_salary;
                $calc = TaxApitRecord::computeMonthlyApit($gross, 'primary', $monthlyRelief);

                $existing = TaxApitRecord::where('tax_year', $shortYear)
                    ->where('payroll_item_id', $item->id)
                    ->first();

                if ($existing && $existing->status === 'remitted') {
                    continue;
                }

                TaxApitRecord::updateOrCreate(
                    [
                        'tax_year' => $shortYear,
                        'payroll_item_id' => $item->id,
                    ],
                    [
                        'payroll_id' => $payroll->id,
                        'employee_id' => $item->employee_id,
                        'employee_name' => $item->employee?->full_name ?? "Employee #{$item->employee_id}",
                        'period_month' => $periodMonth->toDateString(),
                        'due_date' => $dueDate,
                        'employment_type' => 'primary',
                        'gross_remuneration' => $gross,
                        'monthly_relief' => $calc['monthly_relief'],
                        'taxable_remuneration' => $calc['taxable_remuneration'],
                        'apit_amount' => $calc['apit_amount'],
                        'status' => 'calculated',
                        'created_by' => $userId,
                    ]
                );
                $count++;
            }
        });

        return $count;
    }

    /**
     * Match a verified WHT/AIT suffered certificate into CIT TaxPayment.wht_ait_credit.
     */
    public function matchWhtCreditToCit(TaxWithholdingEntry $entry, TaxAssessment $assessment, int $userId): TaxPayment
    {
        if ($this->taxReviewService->isAssessmentLocked($assessment)) {
            throw new \RuntimeException("Y/A {$assessment->financial_year} assessment is {$assessment->status} and locked.");
        }
        if ($entry->direction !== 'suffered_by_us') {
            throw new \RuntimeException('Only WHT/AIT suffered by INSCRIPT can be matched as a CIT credit.');
        }
        if (! $entry->certificate_verified || empty($entry->certificate_number)) {
            throw new \RuntimeException('WHT/AIT certificate number and verification are required before matching to CIT.');
        }
        if ($entry->matched_to_cit) {
            throw new \RuntimeException('This WHT/AIT certificate is already matched to CIT.');
        }

        return DB::transaction(function () use ($entry, $assessment) {
            $payment = TaxPayment::create([
                'assessment_id' => $assessment->id,
                'payment_date' => $entry->transaction_date->toDateString(),
                'amount' => 0.00,
                'wht_ait_credit' => $entry->tax_amount,
                'payment_reference' => 'WHT-CERT-'.$entry->certificate_number,
                'payment_method' => 'wht_ait_certificate',
                'receipt_number' => $entry->certificate_number,
                'notes' => "Matched {$entry->wht_category} credit from {$entry->counterparty_name}",
            ]);

            $entry->update([
                'matched_to_cit' => true,
                'matched_tax_payment_id' => $payment->id,
                'status' => 'credited',
            ]);

            $this->annualTaxService->recalculateAnnualAssessment($assessment);

            FinanceAuditLog::log(
                actionType: 'tax_wht_credit_matched',
                module: 'tax',
                recordId: $entry->id,
                recordType: TaxWithholdingEntry::class,
                newValue: ['payment_id' => $payment->id, 'wht_ait_credit' => $entry->tax_amount],
                reason: "Matched verified WHT/AIT certificate #{$entry->certificate_number} (".finance_money($entry->tax_amount).") to Y/A {$assessment->financial_year}"
            );

            return $payment;
        });
    }
}
