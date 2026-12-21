<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxAssessment extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'financial_year',
        'period_month',
        'assessment_scope',
        'organization_type',
        'accounting_profit_before_tax',
        'allowable_expenses',
        'non_deductible_expenses',
        'capital_allowances',
        'loss_relief_applied',
        'exempt_income',
        'concessionary_income',
        'concessionary_tax_rate',
        'net_tax_adjustments',
        'taxable_profit',
        'applicable_tax_rate',
        'tax_rate_rule_id',
        'estimated_tax_payable',
        'final_tax_payable',
        'tax_credits',
        'tax_payments',
        'outstanding_tax',
        'status',
        'finalized_by',
        'finalized_at',
        'notes',
    ];

    protected $casts = [
        'period_month' => 'date',
        'finalized_at' => 'datetime',
        'accounting_profit_before_tax' => 'decimal:2',
        'allowable_expenses' => 'decimal:2',
        'non_deductible_expenses' => 'decimal:2',
        'capital_allowances' => 'decimal:2',
        'loss_relief_applied' => 'decimal:2',
        'exempt_income' => 'decimal:2',
        'concessionary_income' => 'decimal:2',
        'concessionary_tax_rate' => 'decimal:2',
        'net_tax_adjustments' => 'decimal:2',
        'taxable_profit' => 'decimal:2',
        'applicable_tax_rate' => 'decimal:2',
        'estimated_tax_payable' => 'decimal:2',
        'final_tax_payable' => 'decimal:2',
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

    public function getEffectiveTaxCreditsAttribute(): float
    {
        $paymentWhtCredits = (float) $this->payments()->sum('wht_ait_credit');

        return round((float) $this->tax_credits + $paymentWhtCredits, 2);
    }
}
