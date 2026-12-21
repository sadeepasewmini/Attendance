<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class TaxIndirectTaxEntry extends Model
{
    use BelongsToCompany;

    public const CLASSIFICATIONS = [
        'standard_18' => 'VAT Standard-Rated Supply (18%)',
        'zero_rated_export_0' => 'VAT Zero-Rated Service Export (0%)',
        'exempt' => 'Exempt Supply (0%)',
        'sscl_liable_2_5' => 'SSCL Liable Turnover (2.5%)',
        'sscl_exempt' => 'SSCL Exempt Turnover (0%)',
    ];

    protected $fillable = [
        'company_id',
        'invoice_id',
        'tax_year',
        'tax_type',
        'entry_direction',
        'supply_classification',
        'period_month',
        'invoice_date',
        'invoice_number',
        'counterparty_name',
        'counterparty_vat_tin',
        'net_amount',
        'tax_rate',
        'tax_amount',
        'gross_amount',
        'export_evidence_verified',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'period_month' => 'date',
        'invoice_date' => 'date',
        'net_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'export_evidence_verified' => 'boolean',
    ];
}
