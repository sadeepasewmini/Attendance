<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxServiceExportContract extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'tax_year',
        'assessment_id',
        'customer_name',
        'customer_country',
        'contract_reference',
        'service_description',
        'utilisation_location',
        'utilised_outside_sl',
        'currency_code',
        'foreign_currency_amount',
        'lkr_gross_income',
        'allocated_expenses',
        'net_export_profit',
        'remitted_through_sl_bank',
        'bank_remittance_reference',
        'remittance_date',
        'has_signed_contract',
        'has_invoice',
        'has_bank_advice',
        'has_utilisation_proof',
        'is_eligible_15_percent',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'utilised_outside_sl' => 'boolean',
        'foreign_currency_amount' => 'decimal:2',
        'lkr_gross_income' => 'decimal:2',
        'allocated_expenses' => 'decimal:2',
        'net_export_profit' => 'decimal:2',
        'remitted_through_sl_bank' => 'boolean',
        'remittance_date' => 'date',
        'has_signed_contract' => 'boolean',
        'has_invoice' => 'boolean',
        'has_bank_advice' => 'boolean',
        'has_utilisation_proof' => 'boolean',
        'is_eligible_15_percent' => 'boolean',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(TaxAssessment::class, 'assessment_id');
    }

    /**
     * Evaluate whether the contract meets ALL statutory criteria for the 15% service-export rate:
     * 1. Service utilised outside Sri Lanka
     * 2. Received in foreign currency (not LKR)
     * 3. Remitted through a bank to Sri Lanka
     * 4. Supported by contract, invoice, bank advice, and utilisation proof
     */
    public static function meetsStatutoryExportCriteria(array $attributes): bool
    {
        $currency = strtoupper(trim((string) ($attributes['currency_code'] ?? '')));

        return (bool) ($attributes['utilised_outside_sl'] ?? false)
            && (bool) ($attributes['remitted_through_sl_bank'] ?? false)
            && (bool) ($attributes['has_signed_contract'] ?? false)
            && (bool) ($attributes['has_invoice'] ?? false)
            && (bool) ($attributes['has_bank_advice'] ?? false)
            && (bool) ($attributes['has_utilisation_proof'] ?? false)
            && $currency !== ''
            && $currency !== 'LKR'
            && (float) ($attributes['foreign_currency_amount'] ?? 0) > 0;
    }
}
