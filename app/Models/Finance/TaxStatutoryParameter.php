<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class TaxStatutoryParameter extends Model
{
    use BelongsToCompany;

    public const TAX_TYPES = [
        'cit' => 'Corporate Income Tax',
        'vat' => 'Value Added Tax (VAT)',
        'sscl' => 'Social Security Contribution Levy (SSCL)',
        'wht' => 'WHT / AIT',
        'apit' => 'Payroll APIT',
        'penalty' => 'Interest & Penalties',
    ];

    protected $fillable = [
        'company_id',
        'tax_year',
        'tax_type',
        'param_key',
        'label',
        'value',
        'unit',
        'effective_from',
        'source_reference',
        'notes',
        'updated_by',
    ];

    protected $casts = [
        'value' => 'decimal:4',
        'effective_from' => 'date',
    ];

    /**
     * Default Sri Lankan IRD statutory parameters per Year of Assessment.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultDefinitionsForYear(string $taxYear): array
    {
        $is2026OrLater = preg_match('/^(\d{4})/', $taxYear, $m) && (int) $m[1] >= 2026;
        $ssclAnnual = $is2026OrLater ? 36000000.0000 : 60000000.0000;
        $ssclQuarter = $is2026OrLater ? 9000000.0000 : 15000000.0000;
        $ssclSource = $is2026OrLater
            ? 'SSCL (Amendment) Act No. 10 of 2026 (effective 1 July 2026)'
            : 'Social Security Contribution Levy Act No. 25 of 2022';

        return [
            [
                'tax_type' => 'cit',
                'param_key' => 'cit_standard_rate',
                'label' => 'CIT Standard Corporate Rate',
                'value' => 30.0000,
                'unit' => 'percent',
                'effective_from' => '2025-04-01',
                'source_reference' => 'IRD Tax Chart 2025/26 (IRA Act No. 24 of 2017)',
            ],
            [
                'tax_type' => 'cit',
                'param_key' => 'cit_service_export_max_rate',
                'label' => 'CIT Qualifying Service-Export Max Rate',
                'value' => 15.0000,
                'unit' => 'percent',
                'effective_from' => '2025-04-01',
                'source_reference' => 'IRD Tax Chart 2025/26 (Inland Revenue Amendment Act No. 02 of 2025)',
            ],
            [
                'tax_type' => 'cit',
                'param_key' => 'cit_loss_carryforward_years',
                'label' => 'Loss Carry-Forward Limit',
                'value' => 6.0000,
                'unit' => 'years',
                'effective_from' => '2018-04-01',
                'source_reference' => 'Inland Revenue Act No. 24 of 2017, Sec. 19(1)',
            ],
            [
                'tax_type' => 'vat',
                'param_key' => 'vat_rate',
                'label' => 'VAT Standard Rate',
                'value' => 18.0000,
                'unit' => 'percent',
                'effective_from' => '2024-01-01',
                'source_reference' => 'IRD VAT Guidelines 2025/26',
            ],
            [
                'tax_type' => 'vat',
                'param_key' => 'vat_annual_threshold',
                'label' => 'VAT Annual Registration Threshold (12 Months)',
                'value' => 60000000.0000,
                'unit' => 'lkr',
                'effective_from' => '2024-01-01',
                'source_reference' => 'IRD VAT Thresholds 2025/26 (Rs. 60M/yr or Rs. 15M/qtr)',
            ],
            [
                'tax_type' => 'sscl',
                'param_key' => 'sscl_rate',
                'label' => 'SSCL Rate',
                'value' => 2.5000,
                'unit' => 'percent',
                'effective_from' => '2022-10-01',
                'source_reference' => $ssclSource,
            ],
            [
                'tax_type' => 'sscl',
                'param_key' => 'sscl_annual_threshold',
                'label' => 'SSCL Annual Registration Threshold (4 Quarters)',
                'value' => $ssclAnnual,
                'unit' => 'lkr',
                'effective_from' => $is2026OrLater ? '2026-07-01' : '2022-10-01',
                'source_reference' => $ssclSource,
            ],
            [
                'tax_type' => 'sscl',
                'param_key' => 'sscl_quarter_threshold',
                'label' => 'SSCL Quarterly Registration Threshold',
                'value' => $ssclQuarter,
                'unit' => 'lkr',
                'effective_from' => $is2026OrLater ? '2026-07-01' : '2022-10-01',
                'source_reference' => $ssclSource,
            ],
            [
                'tax_type' => 'apit',
                'param_key' => 'apit_monthly_relief',
                'label' => 'APIT Monthly Primary Employment Relief',
                'value' => 150000.0000,
                'unit' => 'lkr',
                'effective_from' => '2025-04-01',
                'source_reference' => 'IRD APIT Table 01 (Effective 1 April 2025, Act No. 02 of 2025)',
            ],
            [
                'tax_type' => 'penalty',
                'param_key' => 'default_interest_monthly_rate',
                'label' => 'Default Interest Rate (Per Month)',
                'value' => 1.5000,
                'unit' => 'percent',
                'effective_from' => '2018-04-01',
                'source_reference' => 'Inland Revenue Act No. 24 of 2017, Sec. 159',
            ],
            [
                'tax_type' => 'penalty',
                'param_key' => 'late_payment_penalty_rate',
                'label' => 'Late Payment Penalty Rate',
                'value' => 20.0000,
                'unit' => 'percent',
                'effective_from' => '2018-04-01',
                'source_reference' => 'Inland Revenue Act No. 24 of 2017, Sec. 179',
            ],
        ];
    }
}
