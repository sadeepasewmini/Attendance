<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxReserveEntry extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'tax_year',
        'period_month',
        'mode',
        'rate_percent',
        'base_amount',
        'allocated_amount',
        'manual_adjustment',
        'effective_reserve_amount',
        'transferred_to_bank',
        'bank_account_name',
        'bank_transfer_reference',
        'transfer_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'period_month' => 'date',
        'transfer_date' => 'date',
        'rate_percent' => 'decimal:2',
        'base_amount' => 'decimal:2',
        'allocated_amount' => 'decimal:2',
        'manual_adjustment' => 'decimal:2',
        'effective_reserve_amount' => 'decimal:2',
        'transferred_to_bank' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
