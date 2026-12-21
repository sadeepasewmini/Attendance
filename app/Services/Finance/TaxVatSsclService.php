<?php

namespace App\Services\Finance;

use App\Models\Finance\FinanceSetting;
use App\Models\Finance\TaxIndirectTaxEntry;
use App\Models\Finance\TaxIndirectTaxReturn;
use App\Models\Finance\TaxStatutoryParameter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class TaxVatSsclService
{
    public function __construct(
        protected AnnualTaxService $annualTaxService
    ) {}

    public function hasPhase3Tables(): bool
    {
        return Schema::hasTable('tax_indirect_tax_entries')
            && Schema::hasColumn('tax_indirect_tax_entries', 'tax_year')
            && Schema::hasTable('tax_indirect_tax_returns')
            && Schema::hasColumn('tax_indirect_tax_returns', 'tax_year');
    }

    /**
     * Evaluate whether INSCRIPT (PVT) LTD meets or exceeds VAT / SSCL registration thresholds.
     *
     * @return array<string, mixed>
     */
    public function evaluateRegistrationThresholds(string $taxYear): array
    {
        $accounting = $this->annualTaxService->getAnnualAccountingResults($taxYear);
        $months = $accounting['months'];
        $annualTurnover = round((float) $accounting['total_income'], 2);

        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];
        $startYear = $range['start_year'];
        $endYear = $range['end_year'];

        // Quarter buckets (Apr-Jun, Jul-Sep, Oct-Dec, Jan-Mar)
        $quarters = [
            'Q1 (Apr–Jun)' => round((float) $months->where('year', $startYear)->whereBetween('month', [4, 6])->sum('total_income'), 2),
            'Q2 (Jul–Sep)' => round((float) $months->where('year', $startYear)->whereBetween('month', [7, 9])->sum('total_income'), 2),
            'Q3 (Oct–Dec)' => round((float) $months->where('year', $startYear)->whereBetween('month', [10, 12])->sum('total_income'), 2),
            'Q4 (Jan–Mar)' => round((float) $months->where('year', $endYear)->whereBetween('month', [1, 3])->sum('total_income'), 2),
        ];
        $maxQuarterTurnover = max($quarters ?: [0.00]);

        $vatAnnualThreshold = 60000000.00;
        $vatQuarterThreshold = 15000000.00;
        $ssclAnnualThreshold = $startYear >= 2026 ? 36000000.00 : 60000000.00;
        $ssclQuarterThreshold = $startYear >= 2026 ? 9000000.00 : 15000000.00;

        if (Schema::hasTable('tax_statutory_parameters')) {
            $params = TaxStatutoryParameter::where('tax_year', $shortYear)->pluck('value', 'param_key');
            $vatAnnualThreshold = (float) ($params['vat_annual_threshold'] ?? $vatAnnualThreshold);
            $ssclAnnualThreshold = (float) ($params['sscl_annual_threshold'] ?? $ssclAnnualThreshold);
            $ssclQuarterThreshold = (float) ($params['sscl_quarter_threshold'] ?? $ssclQuarterThreshold);
        }

        $vatRegistered = (string) FinanceSetting::get('tax_vat_registered', '0') === '1';
        $ssclRegistered = (string) FinanceSetting::get('tax_sscl_registered', '0') === '1';

        $vatThresholdExceeded = $annualTurnover >= $vatAnnualThreshold || $maxQuarterTurnover >= $vatQuarterThreshold;
        $ssclThresholdExceeded = $annualTurnover >= $ssclAnnualThreshold || $maxQuarterTurnover >= $ssclQuarterThreshold;

        return [
            'annual_turnover' => $annualTurnover,
            'quarters' => $quarters,
            'max_quarter_turnover' => $maxQuarterTurnover,
            'vat' => [
                'registered' => $vatRegistered,
                'annual_threshold' => $vatAnnualThreshold,
                'quarter_threshold' => $vatQuarterThreshold,
                'threshold_exceeded' => $vatThresholdExceeded,
                'pct_of_annual' => $vatAnnualThreshold > 0 ? round(($annualTurnover / $vatAnnualThreshold) * 100, 2) : 0.00,
                'status_label' => $vatRegistered ? 'Registered' : ($vatThresholdExceeded ? 'Registration Required' : 'Below Threshold'),
            ],
            'sscl' => [
                'registered' => $ssclRegistered,
                'annual_threshold' => $ssclAnnualThreshold,
                'quarter_threshold' => $ssclQuarterThreshold,
                'threshold_exceeded' => $ssclThresholdExceeded,
                'pct_of_annual' => $ssclAnnualThreshold > 0 ? round(($annualTurnover / $ssclAnnualThreshold) * 100, 2) : 0.00,
                'status_label' => $ssclRegistered ? 'Registered' : ($ssclThresholdExceeded ? 'Registration Required' : 'Below Threshold'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSummary(string $taxYear): array
    {
        $ready = $this->hasPhase3Tables();
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];
        $thresholds = $this->evaluateRegistrationThresholds($shortYear);

        $entries = $ready
            ? TaxIndirectTaxEntry::where('tax_year', $shortYear)->orderByDesc('invoice_date')->orderByDesc('id')->get()
            : collect();

        $returns = $ready
            ? TaxIndirectTaxReturn::where('tax_year', $shortYear)->orderBy('tax_type')->orderBy('period_start')->get()
            : collect();

        return [
            'ready' => $ready,
            'thresholds' => $thresholds,
            'entries' => $entries,
            'returns' => $returns,
            'vat_output' => round((float) $entries->where('tax_type', 'vat')->where('entry_direction', 'output_sale')->sum('tax_amount'), 2),
            'vat_input' => round((float) $entries->where('tax_type', 'vat')->where('entry_direction', 'input_purchase')->sum('tax_amount'), 2),
            'sscl_total' => round((float) $entries->where('tax_type', 'sscl')->sum('tax_amount'), 2),
        ];
    }

    public function generateReturnSchedule(
        string $taxYear,
        string $taxType,
        string $periodLabel,
        Carbon $periodStart,
        Carbon $periodEnd,
        int $userId
    ): TaxIndirectTaxReturn {
        $range = $this->annualTaxService->parseAssessmentYear($taxYear);
        $shortYear = $range['label_short'];

        $existing = TaxIndirectTaxReturn::where('tax_year', $shortYear)
            ->where('tax_type', $taxType)
            ->where('period_label', $periodLabel)
            ->first();

        if ($existing && in_array($existing->status, ['filed', 'paid'], true)) {
            throw new \RuntimeException("Return {$periodLabel} ({$taxType}) is already {$existing->status} and locked.");
        }

        $entries = TaxIndirectTaxEntry::where('tax_year', $shortYear)
            ->where('tax_type', $taxType)
            ->whereBetween('invoice_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->get();

        $outputTax = round((float) $entries->where('entry_direction', 'output_sale')->sum('tax_amount'), 2);
        $inputTax = $taxType === 'vat'
            ? round((float) $entries->where('entry_direction', 'input_purchase')->sum('tax_amount'), 2)
            : 0.00;
        $netPayable = max(0.00, round($outputTax - $inputTax, 2));
        $dueDate = $periodEnd->copy()->addMonthNoOverflow()->day(20)->toDateString();

        return TaxIndirectTaxReturn::updateOrCreate(
            [
                'tax_year' => $shortYear,
                'tax_type' => $taxType,
                'period_label' => $periodLabel,
            ],
            [
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'due_date' => $dueDate,
                'output_tax' => $outputTax,
                'input_tax' => $inputTax,
                'net_tax_payable' => $netPayable,
                'status' => 'draft',
                'created_by' => $userId,
            ]
        );
    }
}
