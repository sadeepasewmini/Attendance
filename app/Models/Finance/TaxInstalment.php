<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxInstalment extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'tax_year',
        'instalment_number',
        'due_date',
        'calculation_basis',
        'formula_notes',
        'calculated_amount',
        'actual_paid_amount',
        'wht_ait_credit',
        'outstanding_balance',
        'payment_date',
        'payment_reference',
        'status',
        'recorded_by',
        'notes',
    ];

    protected $casts = [
        'instalment_number' => 'integer',
        'due_date' => 'date',
        'payment_date' => 'date',
        'calculated_amount' => 'decimal:2',
        'actual_paid_amount' => 'decimal:2',
        'wht_ait_credit' => 'decimal:2',
        'outstanding_balance' => 'decimal:2',
    ];

    public function payments(): HasMany
    {
        return $this->hasMany(TaxPayment::class, 'instalment_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
