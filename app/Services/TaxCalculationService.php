<?php

namespace App\Services;

use App\Models\TaxRule;

class TaxCalculationService
{
    /**
     * Standard Sri Lanka Monthly APIT Brackets (Effective from Inland Revenue Department rules).
     * Monthly Threshold: LKR 100,000 tax-free.
     * Each progressive slab: LKR 41,667 per month.
     */
    public const DEFAULT_APIT_SLABS = [
        ['limit' => 100000, 'rate' => 0.00],  // First 100,000 @ 0%
        ['limit' => 41667,  'rate' => 0.06],  // Next 41,667 @ 6%
        ['limit' => 41667,  'rate' => 0.12],  // Next 41,667 @ 12%
        ['limit' => 41667,  'rate' => 0.18],  // Next 41,667 @ 18%
        ['limit' => 41667,  'rate' => 0.24],  // Next 41,667 @ 24%
        ['limit' => 41667,  'rate' => 0.30],  // Next 41,667 @ 30%
        ['limit' => null,   'rate' => 0.36],  // Balance over 308,333 @ 36%
    ];

    /**
     * Calculate monthly employee APIT based on active TaxRule or default Sri Lankan IRD progressive brackets.
     */
    public static function calculateEmployeeApit(float $monthlyTaxableEarnings, ?string $period = null): array
    {
        if ($monthlyTaxableEarnings <= 100000) {
            return [
                'taxable_amount' => $monthlyTaxableEarnings,
                'tax_amount' => 0.00,
                'effective_rate' => 0.00,
                'breakdown' => [
                    ['tier' => 'Up to LKR 100,000 (Tax-free)', 'taxable' => min(100000, $monthlyTaxableEarnings), 'rate' => 0.00, 'tax' => 0.00],
                ],
            ];
        }

        // Check if a custom active rule exists for the period
        $activeRule = TaxRule::where('tax_type', 'employee_apit')
            ->where('is_active', true)
            ->latest('effective_from')
            ->first();

        $slabs = ($activeRule && ! empty($activeRule->rules_data['slabs']))
            ? $activeRule->rules_data['slabs']
            : self::DEFAULT_APIT_SLABS;

        $totalTax = 0.00;
        $rem = $monthlyTaxableEarnings;
        $breakdown = [];

        foreach ($slabs as $index => $slab) {
            $limit = $slab['limit'];
            $rate = (float) $slab['rate'];

            if ($limit === null) {
                // Unlimited final slab
                $taxableInSlab = max(0.0, $rem);
            } else {
                $taxableInSlab = min($rem, (float) $limit);
            }

            if ($taxableInSlab > 0) {
                $slabTax = round($taxableInSlab * $rate, 2);
                $totalTax += $slabTax;
                $rem -= $taxableInSlab;

                $breakdown[] = [
                    'tier' => 'Tier '.($index + 1).' ('.($rate * 100).'%)',
                    'taxable' => $taxableInSlab,
                    'rate' => $rate * 100,
                    'tax' => $slabTax,
                ];
            }

            if ($rem <= 0) {
                break;
            }
        }

        $effectiveRate = $monthlyTaxableEarnings > 0 ? round(($totalTax / $monthlyTaxableEarnings) * 100, 2) : 0.00;

        return [
            'taxable_amount' => $monthlyTaxableEarnings,
            'tax_amount' => round($totalTax, 2),
            'effective_rate' => $effectiveRate,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * Calculate Company Income Tax estimate based on Profit Before Tax (PBT).
     * Standard Sri Lanka rate = 30%.
     */
    public static function calculateCompanyTax(float $profitBeforeTax, float $disallowableExpenses = 0.0, float $taxDepreciation = 0.0, float $accountingDepreciation = 0.0): array
    {
        $activeRule = TaxRule::where('tax_type', 'company_income_tax')
            ->where('is_active', true)
            ->latest('effective_from')
            ->first();

        $ratePercent = $activeRule ? (float) $activeRule->standard_rate_percent : 30.00;

        // Reconcile Accounting Profit to Taxable Profit
        // Taxable Profit = Accounting Profit + Disallowables + Accounting Depreciation - Tax Depreciation
        $taxableProfit = max(0.0, $profitBeforeTax + $disallowableExpenses + $accountingDepreciation - $taxDepreciation);
        $taxPayable = round($taxableProfit * ($ratePercent / 100), 2);

        return [
            'profit_before_tax' => $profitBeforeTax,
            'taxable_profit' => $taxableProfit,
            'rate_percent' => $ratePercent,
            'tax_payable' => $taxPayable,
            'calculated_tax' => $taxPayable,
            'disallowables' => $disallowableExpenses,
            'tax_depreciation' => $taxDepreciation,
            'accounting_depreciation' => $accountingDepreciation,
        ];
    }

    /**
     * Calculate Value Added Tax (VAT).
     * Standard Sri Lanka rate = 18%.
     */
    public static function calculateVat(float $taxableSales, float $inputVat = 0.0): array
    {
        $activeRule = TaxRule::where('tax_type', 'vat')
            ->where('is_active', true)
            ->latest('effective_from')
            ->first();

        $ratePercent = $activeRule ? (float) $activeRule->standard_rate_percent : 18.00;

        $outputVat = round($taxableSales * ($ratePercent / 100), 2);
        $netVatPayable = max(0.0, $outputVat - $inputVat);
        $vatRefundable = $inputVat > $outputVat ? round($inputVat - $outputVat, 2) : 0.00;

        return [
            'taxable_sales' => $taxableSales,
            'rate_percent' => $ratePercent,
            'output_vat' => $outputVat,
            'input_vat' => $inputVat,
            'net_vat_payable' => $netVatPayable,
            'tax_payable' => $netVatPayable,
            'calculated_tax' => $outputVat,
            'vat_refundable' => $vatRefundable,
        ];
    }
}
