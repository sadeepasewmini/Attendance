<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxWithholdingEntry extends Model
{
    use BelongsToCompany;

    public const DIRECTIONS = [
        'suffered_by_us' => 'AIT / WHT Suffered (Credit Claimable)',
        'deducted_by_us' => 'WHT Deducted by INSCRIPT (Payable to IRD)',
    ];

    public const CATEGORIES = [
        'ait_interest' => 'Interest / Discount (AIT 10%)',
        'dividends' => 'Dividends (15%)',
        'rent' => 'Rent (> Rs. 100k/mo @ 10%)',
        'resident_service_fee' => 'Resident Service / Prof. Fee (> Rs. 100k/mo @ 5%)',
        'royalties' => 'Royalties (14%)',
        'non_resident_payment' => 'Non-Resident Payment (14% / DTAA)',
        'other' => 'Other WHT / AIT',
    ];

    public const DEFAULT_RATES = [
        'ait_interest' => 10.00,
        'dividends' => 15.00,
        'rent' => 10.00,
        'resident_service_fee' => 5.00,
        'royalties' => 14.00,
        'non_resident_payment' => 14.00,
        'other' => 0.00,
    ];

    protected $fillable = [
        'company_id',
        'invoice_id',
        'tax_year',
        'assessment_id',
        'direction',
        'wht_category',
        'counterparty_name',
        'counterparty_tin',
        'transaction_date',
        'due_date',
        'gross_amount',
        'rate_percent',
        'tax_amount',
        'certificate_number',
        'certificate_verified',
        'matched_to_cit',
        'matched_tax_payment_id',
        'status',
        'remitted_date',
        'ird_payment_reference',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'due_date' => 'date',
        'remitted_date' => 'date',
        'gross_amount' => 'decimal:2',
        'rate_percent' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'certificate_verified' => 'boolean',
        'matched_to_cit' => 'boolean',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(TaxAssessment::class, 'assessment_id');
    }

    public function matchedPayment(): BelongsTo
    {
        return $this->belongsTo(TaxPayment::class, 'matched_tax_payment_id');
    }
}
