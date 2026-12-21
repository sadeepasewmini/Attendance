<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class TaxIndirectTaxReturn extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'tax_year',
        'tax_type',
        'period_label',
        'period_start',
        'period_end',
        'due_date',
        'output_tax',
        'input_tax',
        'net_tax_payable',
        'amount_paid',
        'payment_date',
        'ird_payment_reference',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'due_date' => 'date',
        'payment_date' => 'date',
        'output_tax' => 'decimal:2',
        'input_tax' => 'decimal:2',
        'net_tax_payable' => 'decimal:2',
        'amount_paid' => 'decimal:2',
    ];
}
