<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'tax_calculation_id',
        'payment_date',
        'amount',
        'payment_reference',
        'receipt_number',
        'notes',
        'paid_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(TaxCalculation::class, 'tax_calculation_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
