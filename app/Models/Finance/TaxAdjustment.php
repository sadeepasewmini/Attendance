<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxAdjustment extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'assessment_id',
        'type',
        'description',
        'amount',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(TaxAssessment::class, 'assessment_id');
    }
}
