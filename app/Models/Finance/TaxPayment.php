<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxPayment extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'assessment_id',
        'instalment_id',
        'payment_date',
        'amount',
        'wht_ait_credit',
        'payment_reference',
        'payment_method',
        'receipt_number',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
        'wht_ait_credit' => 'decimal:2',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(TaxAssessment::class, 'assessment_id');
    }

    public function instalment(): BelongsTo
    {
        return $this->belongsTo(TaxInstalment::class, 'instalment_id');
    }
}
