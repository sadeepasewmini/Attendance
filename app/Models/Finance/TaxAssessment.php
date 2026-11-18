<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxAssessment extends Model
{
    protected $fillable = [
        'financial_year',
        'period_month',
        'accounting_profit_before_tax',
        'net_tax_adjustments',
        'taxable_profit',
        'applicable_tax_rate',
        'estimated_tax_payable',
        'tax_credits',
        'tax_payments',
        'outstanding_tax',
        'status',
        'notes',
    ];

    protected $casts = [
        'period_month' => 'date',
        'accounting_profit_before_tax' => 'decimal:2',
        'net_tax_adjustments' => 'decimal:2',
        'taxable_profit' => 'decimal:2',
        'applicable_tax_rate' => 'decimal:2',
        'estimated_tax_payable' => 'decimal:2',
        'tax_credits' => 'decimal:2',
        'tax_payments' => 'decimal:2',
        'outstanding_tax' => 'decimal:2',
    ];

    public function adjustments(): HasMany
    {
        return $this->hasMany(TaxAdjustment::class, 'assessment_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TaxPayment::class, 'assessment_id');
    }
}
