<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxCalculation extends Model
{
    use HasFactory;

    protected $fillable = [
        'tax_rule_id',
        'tax_type',
        'period',
        'taxable_amount',
        'applicable_rate',
        'calculated_tax',
        'adjustments',
        'final_tax_payable',
        'status',
        'calculation_basis',
        'created_by',
        'finalized_by',
        'finalized_at',
    ];

    protected $casts = [
        'taxable_amount' => 'decimal:2',
        'applicable_rate' => 'decimal:2',
        'calculated_tax' => 'decimal:2',
        'adjustments' => 'decimal:2',
        'final_tax_payable' => 'decimal:2',
        'calculation_basis' => 'array',
        'finalized_at' => 'datetime',
    ];

    public function taxRule(): BelongsTo
    {
        return $this->belongsTo(TaxRule::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TaxPayment::class);
    }

    public function getPaidAmountAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function getRemainingDueAttribute(): float
    {
        return max(0.0, (float) $this->final_tax_payable - $this->paid_amount);
    }
}
